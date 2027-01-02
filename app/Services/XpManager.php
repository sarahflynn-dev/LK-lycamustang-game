<?php

namespace App\Services;

use App\Facades\Notifications;
use App\Models\Character\Character;
use App\Models\Gallery\GalleryXp;
use App\Models\Item\ItemTag;
use App\Models\Mustang\Mustang;
use App\Models\User\User;
use App\Models\User\UserItem;
use App\Models\Xp\Level;
use App\Models\Xp\LevelRewardLog;
use App\Models\Xp\XpField;
use App\Models\Xp\XpLog;
use Illuminate\Support\Facades\DB;

class XpManager extends Service {
    /**********************************************************************************************

        FORM

    **********************************************************************************************/

    /**
     * Checks whether a user can change the XP choices on a submission: its owner until it's accepted,
     * and staff until the XP has been given or denied.
     *
     * @param \App\Models\Gallery\GallerySubmission $submission
     * @param User                                  $user
     *
     * @return bool
     */
    public function canEdit($submission, $user) {
        if (!$submission->id) {
            return true;
        }
        if ($submission->xp && $submission->xp->status != 'Pending') {
            return false;
        }

        return $user->hasPower('manage_submissions') ? $submission->status != 'Rejected' : $submission->status == 'Pending' && $submission->user_id == $user->id;
    }

    /**
     * Gets what the submission form needs to ask for XP.
     *
     * @param \App\Models\Gallery\GallerySubmission $submission
     * @param User                                  $user
     *
     * @return array
     */
    public function formData($submission, $user) {
        $saved = $submission->xp->data ?? [];

        return [
            'canEdit'  => $this->canEdit($submission, $user),
            'fields'   => $this->fields($saved),
            'isStaff'  => $user->hasPower('manage_submissions'),
            'saved'    => $saved,
            'stacks'   => $this->addonStacks($submission, $user, $saved),
            'handlers' => $this->handlers($submission)->orderBy('name')->with('user')->get()
                ->mapWithKeys(fn ($handler) => [$handler->id => $handler->name.' ('.$handler->user->name.')'])->toArray(),
        ];
    }

    /**
     * Gets the fields, with each option's id, name and XP. Options already picked for the submission keep
     * the name and XP they had then, even if staff have since changed or removed them.
     *
     * @param array $saved
     *
     * @return \Illuminate\Support\Collection
     */
    public function fields($saved = []) {
        $picked = [];
        foreach (array_merge([$saved['shared'] ?? []], array_column($saved['characters'] ?? [], 'choices')) as $choices) {
            foreach ($choices as $fieldId => $choice) {
                $picked[$fieldId][$choice['id']] = $choice;
            }
        }

        return XpField::form()->map(function ($field) use ($picked) {
            $options = $field->options->mapWithKeys(fn ($option) => [$option->id => ['id' => $option->id, 'name' => $option->name, 'xp' => (int) $option->xp]])->toArray();
            // What was picked replaces the current version, or is added at the end if it's gone
            $options = array_replace($options, $picked[$field->id] ?? []);

            return (object) [
                'id'          => $field->id,
                'name'        => $field->name,
                'isShared'    => (bool) $field->is_shared,
                'isStaffOnly' => (bool) $field->is_staff_only,
                'options'     => $options,
                // Shared fields start on whichever option gives the least
                'default'     => collect($options)->sortBy('xp')->first()['id'] ?? null,
            ];
        });
    }

    /**
     * Gets the handlers that can be added to a submission: those everyone can see, and any already on it.
     *
     * @param \App\Models\Gallery\GallerySubmission $submission
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function handlers($submission) {
        $current = $submission->id ? $submission->handlers()->pluck('character_id') : collect();

        return Character::where(fn ($query) => $query->visible()->orWhereIn('id', $current));
    }

    /**********************************************************************************************

        SAVING

    **********************************************************************************************/

    /**
     * Saves the XP choices from the submission form. Call it once the submission's mustangs and handlers are saved.
     * If the user can no longer change the choices, this only drops characters who aren't in the piece anymore.
     *
     * @param \App\Models\Gallery\GallerySubmission $submission
     * @param array                                 $data
     * @param User                                  $user
     */
    public function sync($submission, $data, $user) {
        // Locked, so that the XP can't be given while it's being changed
        $row = GalleryXp::where('gallery_submission_id', $submission->id)->lockForUpdate()->first();
        $submission->setRelation('xp', $row);
        if ($row && $row->status != 'Pending') {
            return;
        }
        $saved = $row->data ?? [];

        if (!$this->canEdit($submission, $user)) {
            if ($row) {
                $this->save($submission, $row, $this->withoutMissing($submission, $saved));
            }

            return;
        }

        // Without the fields there is nothing to change, such as when the form was opened before XP existed
        if (!isset($data['xp_form'])) {
            if ($row) {
                $this->save($submission, $row, $this->withoutMissing($submission, $saved));
            }

            return;
        }

        $fields = $this->fields($saved);
        $new = ['characters' => [], 'shared' => [], 'addons' => []];

        foreach ($this->postedCharacters($submission, $data) as [$type, $id, $name, $picked]) {
            $choices = [];
            foreach ($fields->where('isShared', false) as $field) {
                if (!empty($picked[$field->id])) {
                    $choices[$field->id] = $this->option($field, $picked[$field->id]);
                }
            }
            if (!$choices) {
                // Only tagged, not earning XP
                continue;
            }
            if (count($choices) != $fields->where('isShared', false)->count()) {
                throw new \Exception('Please choose the '.$fields->where('isShared', false)->pluck('name')->join(', ', ' and ').' for '.$name.', or leave them all empty.');
            }
            $new['characters'][] = ['type' => $type, 'id' => $id, 'choices' => $choices];
        }

        foreach ($fields->where('isShared', true) as $field) {
            // Only staff can set these, so anyone else's choice is ignored
            $choice = $field->isStaffOnly && !$user->hasPower('manage_submissions') ? null : ($data['piece_xp'][$field->id] ?? null);
            $choice = $choice ?: ($saved['shared'][$field->id]['id'] ?? $field->default);
            if ($choice) {
                $new['shared'][$field->id] = $this->option($field, $choice);
            }
        }

        $new['addons'] = $this->postedAddons($submission, $data, $user, $saved, $new['characters']);

        $this->save($submission, $row, $new);
    }

    /**
     * Gives the XP for an accepted submission to its characters, and uses up the attached items.
     *
     * @param \App\Models\Gallery\GallerySubmission $submission
     * @param User                                  $user
     * @param bool                                  $notify     whether to tell the uploader
     *
     * @return bool
     */
    public function award($submission, $user, $notify = true) {
        DB::beginTransaction();

        try {
            $row = $this->lockPending($submission);
            $data = $this->withoutMissing($submission, $row->data);
            $this->release($submission, $this->addonDifference($row->data, $data));

            $earners = [];
            foreach (GalleryXp::calculate($data) as $character) {
                if (!$character['total']) {
                    continue;
                }
                $table = $character['type'] == 'mustang' ? 'mustangs' : 'characters';
                // Locked, so that a level isn't missed if two pieces are approved at once
                $before = (int) DB::table($table)->where('id', $character['id'])->lockForUpdate()->value('xp');
                DB::table($table)->where('id', $character['id'])->increment('xp', $character['total']);
                $this->giveLevelRewards($character['type'], $character['id'], $before, $before + $character['total']);
                if ($character['type'] == 'mustang') {
                    $earners[] = $character['id'];
                }
                XpLog::create([
                    'character_type'        => $character['type'],
                    'character_id'          => $character['id'],
                    'gallery_submission_id' => $submission->id,
                    'xp'                    => $character['total'],
                    'staff_id'              => $user->id,
                ]);
            }

            foreach (User::whereIn('id', Mustang::whereIn('id', $earners)->select('user_id'))->get() as $owner) {
                (new FacilityLevelService)->giveRewards($owner);
            }

            // The items were only held until now
            $this->release($submission, $data['addons']);
            $inventoryManager = new InventoryManager;
            foreach (array_count_values(array_column($data['addons'], 'stack_id')) as $stackId => $quantity) {
                $stack = UserItem::with('item')->lockForUpdate()->find($stackId);
                if (!$stack || $stack->user_id != $submission->user_id || $stack->availableQuantity < $quantity) {
                    throw new \Exception('An item attached to this piece is no longer in its owner\'s inventory. Edit the submission to remove it, then give the XP.');
                }
                if (!$inventoryManager->debitStack($submission->user, 'Used on Gallery Submission', ['data' => 'Used for XP on '.$submission->displayName], $stack, $quantity)) {
                    throw new \Exception('Failed to use up an attached item.');
                }
            }

            $row->update([
                'data'     => $data,
                'total'    => array_sum(array_column(GalleryXp::calculate($data), 'total')),
                'status'   => 'Awarded',
                'staff_id' => $user->id,
            ]);
            $submission->setRelation('xp', $row);

            if (!$this->logAdminAction($user, 'Awarded Gallery XP', 'Gave '.$row->total.' XP for gallery submission '.$submission->displayName)) {
                throw new \Exception('Failed to log admin action.');
            }
            if ($notify) {
                Notifications::create('GALLERY_XP_AWARDED', $submission->user, [
                    'submission_title' => $submission->title,
                    'submission_id'    => $submission->id,
                    'xp'               => $row->total,
                ]);
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Denies the XP for an accepted submission, and returns the attached items. The art stays in the gallery.
     *
     * @param \App\Models\Gallery\GallerySubmission $submission
     * @param User                                  $user
     *
     * @return bool
     */
    public function deny($submission, $user) {
        DB::beginTransaction();

        try {
            $row = $this->lockPending($submission);
            $this->release($submission, $row->data['addons']);
            $row->update(['status' => 'Denied', 'staff_id' => $user->id]);
            $submission->setRelation('xp', $row);

            if (!$this->logAdminAction($user, 'Denied Gallery XP', 'Denied XP for gallery submission '.$submission->displayName)) {
                throw new \Exception('Failed to log admin action.');
            }
            Notifications::create('GALLERY_XP_DENIED', $submission->user, [
                'submission_title' => $submission->title,
                'submission_id'    => $submission->id,
            ]);

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Saves the staff-only choices (Effort) while the XP is waiting.
     *
     * @param \App\Models\Gallery\GallerySubmission $submission
     * @param array                                 $choices    option ids by field id
     * @param User                                  $user
     *
     * @return bool
     */
    public function saveStaffChoices($submission, $choices, $user) {
        DB::beginTransaction();

        try {
            $row = GalleryXp::where('gallery_submission_id', $submission->id)->lockForUpdate()->first();
            if (!$row || $row->status != 'Pending' || !$user->hasPower('manage_submissions') || $submission->status == 'Rejected') {
                throw new \Exception('This submission\'s XP can\'t be changed.');
            }
            $data = $row->data;
            foreach ($this->fields($data)->where('isStaffOnly', true) as $field) {
                if (!empty($choices[$field->id])) {
                    $data['shared'][$field->id] = $this->option($field, $choices[$field->id]);
                }
            }
            $row->update(['data' => $data, 'total' => array_sum(array_column(GalleryXp::calculate($data), 'total'))]);
            $submission->setRelation('xp', $row);

            if (!$this->logAdminAction($user, 'Edited Gallery XP', 'Changed the XP for gallery submission '.$submission->displayName.' to '.$row->total)) {
                throw new \Exception('Failed to log admin action.');
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Closes the XP of a submission that was rejected, and returns the attached items.
     *
     * @param \App\Models\Gallery\GallerySubmission $submission
     * @param User                                  $user
     */
    public function reject($submission, $user) {
        $row = GalleryXp::where('gallery_submission_id', $submission->id)->where('status', 'Pending')->lockForUpdate()->first();
        if ($row) {
            $this->release($submission, $row->data['addons']);
            $row->update(['status' => 'Denied', 'staff_id' => $user->id]);
        }
    }

    /**********************************************************************************************

        OTHER FUNCTIONS

    **********************************************************************************************/

    /**
     * Gives a mustang XP for something it did, along with any level rewards. Throws, so that it's undone with
     * whatever earned it.
     *
     * @param Mustang $mustang
     * @param int     $xp
     */
    public function giveActivityXp($mustang, $xp) {
        if ($xp < 1) {
            return;
        }
        $before = (int) DB::table('mustangs')->where('id', $mustang->id)->lockForUpdate()->value('xp');
        DB::table('mustangs')->where('id', $mustang->id)->increment('xp', $xp);
        XpLog::create(['character_type' => 'mustang', 'character_id' => $mustang->id, 'xp' => $xp]);
        $this->giveLevelRewards('mustang', $mustang->id, $before, $before + $xp);
        if ($owner = User::find($mustang->user_id)) {
            (new FacilityLevelService)->giveRewards($owner);
        }
    }

    /**
     * Gets the uploader's items that can be attached. Staff editing someone else's piece can keep or move
     * the items already on it, but not take more from their inventory.
     *
     * @param \App\Models\Gallery\GallerySubmission $submission
     * @param User                                  $user
     * @param array                                 $saved
     *
     * @return \Illuminate\Support\Collection keyed by stack id: name, xp by character type, and how many can be used
     */
    private function addonStacks($submission, $user, $saved) {
        $held = array_count_values(array_column($saved['addons'] ?? [], 'stack_id'));
        $savedXp = [];
        foreach ($saved['addons'] ?? [] as $addon) {
            $savedXp[$addon['stack_id']][$addon['type']] = $addon['xp'];
        }
        $ownerId = $submission->id ? $submission->user_id : $user->id;

        // What each item gives, and to whom
        $xp = [];
        foreach (ItemTag::active()->whereIn('tag', array_keys(self::ADDON_TAGS))->get() as $tag) {
            if (!empty($tag->data['xp'])) {
                $xp[$tag->item_id][self::ADDON_TAGS[$tag->tag]] = (int) $tag->data['xp'];
            }
        }

        return UserItem::with('item')->where('user_id', $ownerId)
            ->where(fn ($query) => $query->whereIn('item_id', array_keys($xp))->orWhereIn('id', array_keys($held)))
            ->get()->filter(fn ($stack) => $stack->item)->mapWithKeys(fn ($stack) => [$stack->id => [
                'item_id' => $stack->item_id,
                'name'    => $stack->item->name,
                'xp'      => array_replace($xp[$stack->item_id] ?? [], $savedXp[$stack->id] ?? []),
                'free'    => ($ownerId == $user->id ? max(0, $stack->availableQuantity) : 0) + ($held[$stack->id] ?? 0),
            ]])->filter(fn ($stack) => $stack['free'] > 0)->sortBy('name');
    }

    /**
     * Gets a submission's XP, locked, if it can be given or denied now.
     *
     * @param \App\Models\Gallery\GallerySubmission $submission
     *
     * @return GalleryXp
     */
    private function lockPending($submission) {
        if ($submission->status != 'Accepted') {
            throw new \Exception('This submission hasn\'t been accepted.');
        }
        $row = GalleryXp::where('gallery_submission_id', $submission->id)->lockForUpdate()->first();
        if (!$row) {
            throw new \Exception('This submission has no XP to give.');
        }
        if ($row->status != 'Pending') {
            throw new \Exception('This submission\'s XP has already been '.($row->status == 'Awarded' ? 'given' : 'denied').'.');
        }

        return $row;
    }

    /**
     * Gives a character's owner the rewards for every level it has just reached. Each level only rewards
     * a character once, even if staff change how much XP it needs later.
     *
     * @param string $type
     * @param int    $id
     * @param int    $before the character's XP before
     * @param int    $after  and now
     */
    private function giveLevelRewards($type, $id, $before, $after) {
        $levels = Level::where('xp', '>', $before)->where('xp', '<=', $after)->orderBy('xp')->get();
        if (!$levels->count()) {
            return;
        }
        $character = $type == 'mustang' ? Mustang::find($id) : Character::find($id);
        $owner = $character && $character->user_id ? User::find($character->user_id) : null;
        if (!$owner) {
            return;
        }

        foreach ($levels as $level) {
            $key = ['character_type' => $type, 'character_id' => $id, 'level_id' => $level->id];
            if (!$level->rewardText || LevelRewardLog::where($key)->exists()) {
                continue;
            }
            LevelRewardLog::create($key + ['user_id' => $owner->id]);
            $given = fillUserAssets($level->rewardAssets, null, $owner, 'Level Rewards', [
                'data' => 'Reward for '.$character->displayName.' reaching '.e($level->name),
            ]);
            if ($given === false) {
                throw new \Exception('Failed to give the rewards for '.$level->name.'.');
            }
            Notifications::create('LEVEL_REWARD', $owner, [
                'character_name' => $character->displayName,
                'level_name'     => e($level->name),
                'rewards'        => createRewardsString($given),
            ]);
        }
    }

    /**
     * Gets an option by its id, as it should be saved.
     *
     * @param object $field
     * @param mixed  $id
     *
     * @return array
     */
    private function option($field, $id) {
        if (!is_scalar($id) || !isset($field->options[(int) $id])) {
            throw new \Exception('Invalid '.$field->name.' selected.');
        }

        return $field->options[(int) $id];
    }

    /**
     * Matches the choices on the form to the characters they're for.
     * The form sends each choice as a list, in the same order as the characters.
     *
     * @param \App\Models\Gallery\GallerySubmission $submission
     * @param array                                 $data
     *
     * @return array type, id, name, and option ids by field id
     */
    private function postedCharacters($submission, $data) {
        $characters = [];
        $mustangs = Mustang::whereIn('id', $submission->mustangs()->pluck('mustang_id'))->get()->keyBy('slug');
        $handlers = Character::whereIn('id', $submission->handlers()->pluck('character_id'))->get()->keyBy('id');
        foreach (['mustang' => [$mustangs, 'slug'], 'handler' => [$handlers, 'handler_id']] as $type => [$models, $input]) {
            foreach ((array) ($data[$input] ?? []) as $key => $code) {
                $model = $models->get($code);
                if ($model) {
                    $picked = array_map(fn ($list) => is_array($list) ? ($list[$key] ?? null) : null, (array) ($data[$type.'_xp'] ?? []));
                    $characters[] = [$type, $model->id, $model->name ?: $model->slug, $picked];
                }
            }
        }

        return $characters;
    }

    /**
     * Checks the item addons on the form.
     *
     * @param \App\Models\Gallery\GallerySubmission $submission
     * @param array                                 $data
     * @param User                                  $user
     * @param array                                 $saved
     * @param array                                 $characters the ones earning XP
     *
     * @return array
     */
    private function postedAddons($submission, $data, $user, $saved, $characters) {
        $addons = [];
        $stackIds = array_filter((array) ($data['addon_stack'] ?? []));
        if (!$stackIds) {
            return [];
        }
        if (count($stackIds) > self::MAX_ADDONS) {
            throw new \Exception('You can attach up to '.self::MAX_ADDONS.' items to a piece.');
        }
        UserItem::whereIn('id', $stackIds)->lockForUpdate()->get();
        $stacks = $this->addonStacks($submission, $user, $saved);
        $this->checkAddonCharacters($submission, $stacks->only($stackIds));
        $used = [];
        foreach ($stackIds as $key => $stackId) {
            $stack = $stacks->get((int) $stackId);
            if (!$stack) {
                throw new \Exception('One of the item addons isn\'t available. It may already be in use somewhere else.');
            }
            $used[$stackId] = ($used[$stackId] ?? 0) + 1;
            if ($used[$stackId] > $stack['free']) {
                throw new \Exception('You don\'t have enough '.$stack['name'].' to attach that many.');
            }

            // Who it's for, such as mustang:G-001 or handler:1
            [$type, $code] = array_pad(explode(':', (string) ($data['addon_target'][$key] ?? ''), 2), 2, null);
            if (!in_array($type, self::ADDON_TAGS) || $code === null) {
                throw new \Exception('Please choose which character to use '.$stack['name'].' on.');
            }
            if (!isset($stack['xp'][$type])) {
                throw new \Exception($stack['name'].' can\'t be used on a '.$type.'.');
            }
            $ids = $type == 'mustang' ? Mustang::where('slug', $code)->pluck('id')->all() : [(int) $code];
            $character = collect($characters)->first(fn ($character) => $character['type'] == $type && in_array($character['id'], $ids));
            if (!$character) {
                throw new \Exception($stack['name'].' has to be used on a '.$type.' in this piece that is earning XP.');
            }

            $addons[] = [
                'type'     => $type,
                'id'       => $character['id'],
                'stack_id' => (int) $stackId,
                'item_id'  => $stack['item_id'],
                'name'     => $stack['name'],
                'xp'       => $stack['xp'][$type],
            ];
        }

        return $addons;
    }

    /**
     * Checks that the piece has someone each attached item can be used on.
     *
     * @param \App\Models\Gallery\GallerySubmission $submission
     * @param \Illuminate\Support\Collection        $stacks
     */
    private function checkAddonCharacters($submission, $stacks) {
        $linked = array_filter(['mustang' => $submission->mustangs()->exists(), 'handler' => $submission->handlers()->exists()]);
        $problems = $stacks->filter(fn ($stack) => $stack['xp'] && !array_intersect_key($stack['xp'], $linked))->map(function ($stack) {
            $types = implode(' or ', array_keys($stack['xp']));

            return $stack['name'].' can only be used on a '.$types.', but no '.$types.' is linked to this piece. Add one, or remove the item.';
        });
        if ($problems->count()) {
            throw new \Exception($problems->implode(' '));
        }
    }

    /**
     * Drops characters who aren't in the piece anymore, or have been deleted, along with their addons.
     *
     * @param \App\Models\Gallery\GallerySubmission $submission
     * @param array                                 $data
     *
     * @return array
     */
    private function withoutMissing($submission, $data) {
        $present = [
            'mustang' => Mustang::whereIn('id', $submission->mustangs()->pluck('mustang_id'))->pluck('id')->all(),
            'handler' => Character::whereIn('id', $submission->handlers()->pluck('character_id'))->pluck('id')->all(),
        ];
        foreach (['characters', 'addons'] as $list) {
            $data[$list] = array_values(array_filter($data[$list], fn ($row) => in_array($row['id'], $present[$row['type']])));
        }

        return $data;
    }

    /**
     * Saves a submission's XP, holding the items on it and returning those taken off.
     *
     * @param \App\Models\Gallery\GallerySubmission $submission
     * @param GalleryXp|null                        $row
     * @param array                                 $data
     */
    private function save($submission, $row, $data) {
        if ($row) {
            $this->release($submission, $row->data['addons']);
        }
        if (!$data['characters']) {
            // Nobody is earning XP
            if ($row) {
                $row->delete();
            }
            $submission->setRelation('xp', null);

            return;
        }
        foreach (array_count_values(array_column($data['addons'], 'stack_id')) as $stackId => $quantity) {
            $stack = UserItem::with('item')->lockForUpdate()->find($stackId);
            $stack->submission_count += $quantity;
            $stack->save();
        }
        $row ??= new GalleryXp(['gallery_submission_id' => $submission->id, 'status' => 'Pending']);
        $row->fill(['data' => $data, 'total' => array_sum(array_column(GalleryXp::calculate($data), 'total'))])->save();
        $submission->setRelation('xp', $row);
    }

    /**
     * Stops holding items.
     *
     * @param \App\Models\Gallery\GallerySubmission $submission
     * @param array                                 $addons
     */
    private function release($submission, $addons) {
        foreach (array_count_values(array_column($addons, 'stack_id')) as $stackId => $quantity) {
            $stack = UserItem::with('item')->lockForUpdate()->find($stackId);
            if ($stack) {
                $stack->submission_count = max(0, $stack->submission_count - $quantity);
                $stack->save();
            }
        }
    }

    /**
     * Gets the addons that are in the first set of data but not the second.
     *
     * @param array $before
     * @param array $after
     *
     * @return array
     */
    private function addonDifference($before, $after) {
        return array_filter($before['addons'], fn ($addon) => !in_array($addon, $after['addons']));
    }
    /*
    |--------------------------------------------------------------------------
    | XP Manager
    |--------------------------------------------------------------------------
    |
    | Handles the XP mustangs and handlers earn from gallery submissions:
    | saving what was chosen on the form, holding the items attached to it,
    | and giving or denying the XP. GalleryManager calls sync() and reject()
    | inside its own transactions, so they throw instead of returning false.
    |
    */

    /** How many item addons a piece can have, counting every copy. */
    public const MAX_ADDONS = 3;

    /** The item tags for addons, and who each is for. */
    public const ADDON_TAGS = [
        'gallery_addon_mustang' => 'mustang',
        'gallery_addon_handler' => 'handler',
    ];
}
