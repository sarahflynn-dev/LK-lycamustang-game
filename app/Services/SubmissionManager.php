<?php

namespace App\Services;

use App\Facades\Notifications;
use App\Facades\Settings;
use App\Models\Character\Character;
use App\Models\Currency\Currency;
use App\Models\Gallery\GallerySubmission;
use App\Models\Item\Item;
use App\Models\Loot\LootTable;
use App\Models\Mission\Mission;
use App\Models\Mustang\Mustang;
use App\Models\Raffle\Raffle;
use App\Models\Submission\Submission;
use App\Models\Submission\SubmissionCharacter;
use App\Models\Submission\SubmissionMustang;
use App\Models\User\User;
use App\Models\User\UserItem;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class SubmissionManager extends Service {
    /**
     * Creates a new submission.
     *
     * @param array $data
     * @param User  $user
     * @param bool  $isClaim
     * @param mixed $isDraft
     *
     * @return mixed
     */
    public function createSubmission($data, $user, $isClaim = false, $isDraft = false) {
        DB::beginTransaction();

        try {
            // 1. check that the mission can be submitted at this time
            // 2. check that the mustangs selected exist (are visible too)
            // 3. check that the currencies selected can be attached to mustangs
            if (!$isClaim && !Settings::get('is_missions_open')) {
                throw new \Exception('The mission queue is closed for entries.');
            } elseif ($isClaim && !Settings::get('is_claims_open')) {
                throw new \Exception('The claim queue is closed for entries.');
            }
            if (!$isClaim && !isset($data['mission_id'])) {
                throw new \Exception('Please select a mission.');
            }
            if (!$isClaim) {
                $mission = Mission::active()->where('id', $data['mission_id'])->with('rewards')->first();
                if (!$mission) {
                    throw new \Exception('Invalid mission selected.');
                }

                if ($mission->staff_only && !$user->isStaff) {
                    throw new \Exception('This mission may only be submitted to by staff members.');
                }
                if ($mission->facility_only && $user->isWildHerd) {
                    throw new \Exception('This mission is only open to users with a Facility.');
                }
                if (!$mission->meetsPrerequisites($user)) {
                    throw new \Exception('You don\'t meet the requirements for this mission yet.');
                }
            } else {
                $mission = null;
            }

            // Create the submission itself.
            $submission = Submission::create([
                'user_id'   => $user->id,
                'url'       => $data['url'] ?? null,
                'status'    => $isDraft ? 'Draft' : 'Pending',
                'comments'  => $data['comments'],
                'data'      => null,
                'geno_id'   => $isClaim ? $this->claimGeno($data, $user) : null,
            ] + ($isClaim ? [] : [
                'gallery_submission_id' => $this->entryPiece($data, $mission, $user, null, !$isDraft),
                'mission_id'            => $mission->id,
                'is_wild_herd'          => $user->isWildHerd,
            ]));

            // Set items that have been attached.
            $assets = $this->createUserAttachments($submission, $data, $user);
            $userAssets = $assets['userAssets'];
            $missionRewards = $assets['missionRewards'];

            $submission->update([
                'data' => json_encode([
                    'user'    => Arr::only(getDataReadyAssets($userAssets), ['user_items', 'currencies']),
                    'rewards' => getDataReadyAssets($missionRewards),
                ]), // list of rewards and addons
            ]);

            // Set mustangs that have been attached.
            $this->createMustangAttachments($submission, $data);
            $this->createCharacterAttachments($submission, $data, $mission, $user);

            return $this->commitReturn($submission);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Edits an existing submission.
     *
     * @param array $data
     * @param User  $user
     * @param bool  $isClaim
     * @param mixed $submission
     * @param mixed $isSubmit
     *
     * @return mixed
     */
    public function editSubmission($submission, $data, $user, $isClaim = false, $isSubmit = false) {
        DB::beginTransaction();

        try {
            // 1. check that the mission can be submitted at this time
            // 2. check that the mustangs selected exist (are visible too)
            // 3. check that the currencies selected can be attached to mustangs
            if (!$isClaim && !Settings::get('is_missions_open')) {
                throw new \Exception('The mission queue is closed for entries.');
            } elseif ($isClaim && !Settings::get('is_claims_open')) {
                throw new \Exception('The claim queue is closed for entries.');
            }
            if (!$isClaim && !isset($data['mission_id'])) {
                throw new \Exception('Please select a mission.');
            }
            if (!$isClaim) {
                $mission = Mission::active()->where('id', $data['mission_id'])->with('rewards')->first();
                if (!$mission) {
                    throw new \Exception('Invalid mission selected.');
                }
                if ($mission->facility_only && $user->isWildHerd) {
                    throw new \Exception('This mission is only open to users with a Facility.');
                }
                if (!$mission->meetsPrerequisites($user)) {
                    throw new \Exception('You don\'t meet the requirements for this mission yet.');
                }
            } else {
                $mission = null;
            }

            // The Geno this claim edits, if any. This claim is a draft, so it doesn't count against the Geno yet.
            if ($isClaim) {
                $submission->update(['geno_id' => $this->claimGeno($data, $user)]);
            }

            // First, return all items and currency applied.
            // Also, as this is an edit, delete all attached mustangs to be re-applied later.
            $this->removeAttachments($submission);
            SubmissionMustang::where('submission_id', $submission->id)->delete();

            if ($isSubmit) {
                $submission->update(['status' => 'Pending']);
            }

            // Then, re-attach everything fresh.
            $assets = $this->createUserAttachments($submission, $data, $user);
            $userAssets = $assets['userAssets'];
            $missionRewards = $assets['missionRewards'];
            $this->createMustangAttachments($submission, $data);
            $this->createCharacterAttachments($submission, $data, $mission, $user);

            // Modify submission
            $submission->update([
                'url'           => $data['url'] ?? null,
                'updated_at'    => Carbon::now(),
                'comments'      => $data['comments'],
                'data'          => json_encode([
                    'user'          => Arr::only(getDataReadyAssets($userAssets), ['user_items', 'currencies']),
                    'rewards'       => getDataReadyAssets($missionRewards),
                ]), // list of rewards and addons
            ] + ($isClaim ? [] : ['mission_id' => $mission->id, 'is_wild_herd' => $user->isWildHerd, 'gallery_submission_id' => $this->entryPiece($data, $mission, $user, $submission, $isSubmit)]));

            return $this->commitReturn($submission);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Cancels a submission.
     *
     * @param mixed $data the submission data
     * @param mixed $user the user performing the cancellation
     */
    public function cancelSubmission($data, $user) {
        DB::beginTransaction();

        try {
            // 1. check that the submission exists
            // 2. check that the submission is pending
            if (!isset($data['submission'])) {
                $submission = Submission::where('status', 'Pending')->where('id', $data['id'])->first();
            } elseif ($data['submission']->status == 'Pending') {
                $submission = $data['submission'];
            } else {
                $submission = null;
            }
            if (!$submission) {
                throw new \Exception('Invalid entry.');
            }

            // Set staff comments
            if (isset($data['staff_comments']) && $data['staff_comments']) {
                $data['parsed_staff_comments'] = parse($data['staff_comments']);
            } else {
                $data['parsed_staff_comments'] = null;
            }

            $assets = $submission->data;
            $userAssets = $assets['user'];
            // Remove mission-only rewards
            $missionRewards = $this->removeMissionAttachments($submission);

            if ($user->id != $submission->user_id) {
                // The only things we need to set are:
                // 1. staff comment
                // 2. staff ID
                // 3. status
                $submission->update([
                    'staff_comments'        => $data['staff_comments'],
                    'parsed_staff_comments' => $data['parsed_staff_comments'],
                    'updated_at'            => Carbon::now(),
                    'staff_id'              => $user->id,
                    'status'                => 'Draft',
                    'data'                  => json_encode([
                        'user'      => $userAssets,
                        'rewards'   => getDataReadyAssets($missionRewards),
                    ]), // list of rewards and addons
                ]);

                Notifications::create($submission->mission_id ? 'SUBMISSION_CANCELLED' : 'CLAIM_CANCELLED', $submission->user, [
                    'staff_url'     => $user->url,
                    'staff_name'    => $user->name,
                    'submission_id' => $submission->id,
                ]);
            } else {
                // This is when a user cancels their own submission back into draft form
                $submission->update([
                    'status'     => 'Draft',
                    'updated_at' => Carbon::now(),
                    'data'       => json_encode([
                        'user'      => $userAssets,
                        'rewards'   => getDataReadyAssets($missionRewards),
                    ]), // list of rewards and addons
                ]);
            }

            return $this->commitReturn($submission);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Rejects a submission.
     *
     * @param array $data
     * @param User  $user
     *
     * @return mixed
     */
    public function rejectSubmission($data, $user) {
        DB::beginTransaction();

        try {
            // 1. check that the submission exists
            // 2. check that the submission is pending
            if (!isset($data['submission'])) {
                $submission = Submission::where('status', 'Pending')->where('id', $data['id'])->first();
            } elseif ($data['submission']->status == 'Pending') {
                $submission = $data['submission'];
            } else {
                $submission = null;
            }
            if (!$submission) {
                throw new \Exception('Invalid entry.');
            }

            // Return all items and currency applied.
            $this->removeAttachments($submission);

            if (isset($data['staff_comments']) && $data['staff_comments']) {
                $data['parsed_staff_comments'] = parse($data['staff_comments']);
            } else {
                $data['parsed_staff_comments'] = null;
            }

            // The only things we need to set are:
            // 1. staff comment
            // 2. staff ID
            // 3. status
            $submission->update([
                'staff_comments'        => $data['staff_comments'],
                'parsed_staff_comments' => $data['parsed_staff_comments'],
                'staff_id'              => $user->id,
                'status'                => 'Rejected',
            ]);

            Notifications::create($submission->mission_id ? 'SUBMISSION_REJECTED' : 'CLAIM_REJECTED', $submission->user, [
                'staff_url'     => $user->url,
                'staff_name'    => $user->name,
                'submission_id' => $submission->id,
            ]);

            if (!$this->logAdminAction($user, 'Submission Rejected', 'Rejected submission <a href="'.$submission->viewurl.'">#'.$submission->id.'</a>')) {
                throw new \Exception('Failed to log admin action.');
            }

            return $this->commitReturn($submission);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Approves a submission.
     *
     * @param array $data
     * @param User  $user
     *
     * @return mixed
     */
    public function approveSubmission($data, $user) {
        DB::beginTransaction();

        try {
            // 1. check that the submission exists
            // 2. check that the submission is pending
            $submission = Submission::where('status', 'Pending')->where('id', $data['id'])->first();
            if (!$submission) {
                throw new \Exception('Invalid entry.');
            }

            // Remove any added items, hold counts, and add logs
            $addonData = $submission->data['user'];
            $inventoryManager = new InventoryManager;
            if (isset($addonData['user_items'])) {
                $stacks = $addonData['user_items'];
                foreach ($addonData['user_items'] as $userItemId => $quantity) {
                    $userItemRow = UserItem::find($userItemId);
                    if (!$userItemRow) {
                        throw new \Exception('Cannot return an invalid item. ('.$userItemId.')');
                    }
                    if ($userItemRow->submission_count < $quantity) {
                        throw new \Exception('Cannot return more items than was held. ('.$userItemId.')');
                    }
                    $userItemRow->submission_count -= $quantity;
                    $userItemRow->save();
                }

                // Workaround for user not being unset after inventory shuffling, preventing proper staff ID assignment
                $staff = $user;

                foreach ($stacks as $stackId=> $quantity) {
                    $stack = UserItem::find($stackId);
                    $user = User::find($submission->user_id);
                    if (!$inventoryManager->debitStack($user, $submission->mission_id ? 'Mission Approved' : 'Claim Approved', ['data' => 'Item used in entry (<a href="'.$submission->viewUrl.'">#'.$submission->id.'</a>)'], $stack, $quantity)) {
                        throw new \Exception('Failed to create log for item stack.');
                    }
                }

                // Set user back to the processing staff member, now that addons have been properly processed.
                $user = $staff;
            }

            // Log currency removal, etc.
            $currencyManager = new CurrencyManager;
            if (isset($addonData['currencies']) && $addonData['currencies']) {
                foreach ($addonData['currencies'] as $currencyId=> $quantity) {
                    $currency = Currency::find($currencyId);
                    if (!$currencyManager->createLog(
                        $submission->user_id,
                        'User',
                        null,
                        null,
                        $submission->mission_id ? 'Mission Approved' : 'Claim Approved',
                        'Used in '.($submission->mission_id ? 'mission' : 'claim').' (<a href="'.$submission->viewUrl.'">#'.$submission->id.'</a>)',
                        $currencyId,
                        $quantity
                    )) {
                        throw new \Exception('Failed to create currency log.');
                    }
                }
            }

            // The mustang identification comes in both the slug field and as mustang IDs
            // that key the reward ID/quantity arrays.
            // We'll need to match mustangs to the rewards for them.
            // First, check if the mustangs are accessible to begin with.
            if (isset($data['slug'])) {
                $mustangs = Mustang::geno(0)->visible()->whereIn('slug', $data['slug'])->get();
                if (count($mustangs) != count($data['slug'])) {
                    throw new \Exception('One or more of the selected mustangs do not exist.');
                }
            } else {
                $mustangs = [];
            }

            // Get the updated set of rewards
            $rewards = $this->processRewards($data, false, true);

            // Logging data
            $missionLogType = $submission->mission_id ? 'Mission Rewards' : 'Claim Rewards';
            $missionData = [
                'data' => 'Received rewards for '.($submission->mission_id ? 'entry' : 'claim').' (<a href="'.$submission->viewUrl.'">#'.$submission->id.'</a>)',
            ];

            // Distribute user rewards
            if (!$rewards = fillUserAssets($rewards, $user, $submission->user, $missionLogType, $missionData)) {
                throw new \Exception('Failed to distribute rewards to user.');
            }

            // Retrieve all reward IDs for mustangs
            $currencyIds = [];
            $itemIds = [];
            $tableIds = [];
            if (isset($data['mustang_currency_id'])) {
                foreach ($data['mustang_currency_id'] as $c) {
                    foreach ($c as $currencyId) {
                        $currencyIds[] = $currencyId;
                    }
                } // Non-expanded mustang rewards
            } elseif (isset($data['mustang_rewardable_id'])) {
                $data['mustang_rewardable_id'] = array_map([$this, 'innerNull'], $data['mustang_rewardable_id']);
                foreach ($data['mustang_rewardable_id'] as $ckey => $c) {
                    foreach ($c as $key                            => $id) {
                        switch ($data['mustang_rewardable_type'][$ckey][$key]) {
                            case 'Currency': $currencyIds[] = $id;
                                break;
                            case 'Item': $itemIds[] = $id;
                                break;
                            case 'LootTable': $tableIds[] = $id;
                                break;
                        }
                    }
                } // Expanded mustang rewards
            }
            array_unique($currencyIds);
            array_unique($itemIds);
            array_unique($tableIds);
            $currencies = Currency::whereIn('id', $currencyIds)->where('is_mustang_owned', 1)->get()->keyBy('id');
            $items = Item::whereIn('id', $itemIds)->get()->keyBy('id');
            $tables = LootTable::whereIn('id', $tableIds)->get()->keyBy('id');

            // We're going to remove all mustangs from the submission and reattach them with the updated data
            $submission->mustangs()->delete();

            // Distribute mustang rewards
            foreach ($mustangs as $c) {
                // Users might not pass in clean arrays (may contain redundant data) so we need to clean that up
                $assets = $this->processRewards($data + ['mustang_id' => $c->id, 'currencies' => $currencies, 'items' => $items, 'tables' => $tables], true);

                if (!$assets = fillMustangAssets($assets, $user, $c, $missionLogType, $missionData, $submission->user)) {
                    throw new \Exception('Failed to distribute rewards to mustang.');
                }

                SubmissionMustang::create([
                    'mustang_id'    => $c->id,
                    'submission_id' => $submission->id,
                    'data'          => json_encode(getDataReadyAssets($assets)),
                ]);
            }

            // Place characters in the category they were entered for, leaving out any that staff unticked
            $placed = array_map('intval', Arr::wrap($data['character_ids'] ?? []));
            foreach ($submission->characters()->with('character')->get() as $row) {
                if ($row->character && $row->character->user_id == $submission->user_id && in_array($row->character_id, $placed)) {
                    $row->character->update(['character_category_id' => $row->character_category_id]);
                    $row->update(['is_awarded' => 1]);
                }
            }

            // Increment user submission count if it's a mission
            if ($submission->mission_id) {
                $user->settings->submission_count++;
                $user->settings->save();
            }

            if (isset($data['staff_comments']) && $data['staff_comments']) {
                $data['parsed_staff_comments'] = parse($data['staff_comments']);
            } else {
                $data['parsed_staff_comments'] = null;
            }

            // Finally, set:
            // 1. staff comments
            // 2. staff ID
            // 3. status
            // 4. final rewards
            $submission->update([
                'staff_comments'        => $data['staff_comments'],
                'parsed_staff_comments' => $data['parsed_staff_comments'],
                'staff_id'              => $user->id,
                'status'                => 'Approved',
                'data'                  => json_encode([
                    'user'    => $addonData,
                    'rewards' => getDataReadyAssets($rewards),
                ]), // list of rewards
            ]);

            Notifications::create($submission->mission_id ? 'SUBMISSION_APPROVED' : 'CLAIM_APPROVED', $submission->user, [
                'staff_url'     => $user->url,
                'staff_name'    => $user->name,
                'submission_id' => $submission->id,
            ]);

            if (!$this->logAdminAction($user, 'Submission Approved', 'Approved submission <a href="'.$submission->viewurl.'">#'.$submission->id.'</a>')) {
                throw new \Exception('Failed to log admin action.');
            }

            return $this->commitReturn($submission);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes a submission.
     *
     * @param mixed $data the data of the submission to be deleted
     * @param mixed $user the user performing the deletion
     */
    public function deleteSubmission($data, $user) {
        DB::beginTransaction();
        try {
            // 1. check that the submission exists
            // 2. check that the submission is a draft
            if (!isset($data['submission'])) {
                $submission = Submission::where('status', 'Draft')->where('id', $data['id'])->first();
            } elseif ($data['submission']->status == 'Pending') {
                $submission = $data['submission'];
            } else {
                $submission = null;
            }
            if (!$submission) {
                throw new \Exception('Invalid entry.');
            }
            if ($user->id != $submission->user_id) {
                throw new \Exception('This is not your entry.');
            }

            // Remove mustangs and attachments.
            SubmissionMustang::where('submission_id', $submission->id)->delete();
            $submission->characters()->delete();
            $this->removeAttachments($submission);
            $submission->delete();

            return $this->commitReturn($submission);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }
    /*
    |--------------------------------------------------------------------------
    | Submission Manager
    |--------------------------------------------------------------------------
    |
    | Handles creation and modification of submission data.
    |
    */

    /**
     * Checks the Geno a claim edits: one of the user's own, with edits left.
     *
     * @param array $data
     * @param User  $user
     *
     * @return int|null the Geno's ID, or null if none was picked
     */
    private function claimGeno($data, $user) {
        if (empty($data['geno_id'])) {
            return null;
        }
        // Held while the claim is saved, so two claims at once can't both use the last edit
        $geno = Mustang::where('id', (int) $data['geno_id'])->where('is_geno', 1)->where('user_id', $user->id)->lockForUpdate()->first();
        if (!$geno) {
            throw new \Exception('Please pick one of your own Genos.');
        }
        if ($geno->genoEditsLeft <= 0) {
            throw new \Exception('You have used up all of your edits for '.$geno->fullName.'. Please submit a design instead.');
        }

        return $geno->id;
    }

    /**************************************************************************************************************
     *
     * PRIVATE FUNCTIONS
     *
     **************************************************************************************************************/

    /**
     * Checks the gallery piece picked for a mission entry. When the entry is being sent in, also checks that the
     * user has no other entry for the mission waiting, and hasn't been rewarded for the piece on it before.
     *
     * @param array           $data
     * @param Mission         $mission
     * @param User            $user
     * @param Submission|null $current the entry being edited
     * @param bool            $isSent
     *
     * @return int|null
     */
    private function entryPiece($data, $mission, $user, $current, $isSent) {
        $id = (int) ($data['gallery_submission_id'] ?? 0) ?: null;
        if ($id && !GallerySubmission::entryChoices($user)->where('id', $id)->exists()) {
            throw new \Exception('Please choose one of your own gallery pieces.');
        }
        if ($isSent) {
            // Holding the user's row means two requests at once can't both get through
            User::where('id', $user->id)->lockForUpdate()->first();
            $others = Submission::where('user_id', $user->id)->where('mission_id', $mission->id)->when($current, fn ($query) => $query->where('id', '!=', $current->id));
            if ((clone $others)->where('status', 'Pending')->exists()) {
                throw new \Exception('You already have an entry for this mission waiting for staff. You can enter it again once that one is answered.');
            }
            if ($id && (clone $others)->where('status', 'Approved')->where('gallery_submission_id', $id)->exists()) {
                throw new \Exception('You\'ve already been rewarded for this piece on this mission. Please choose a different one.');
            }
        }

        return $id;
    }

    /**
     * Helper function to remove all empty/zero/falsey values.
     *
     * @param array $value
     *
     * @return array
     */
    private function innerNull($value) {
        return array_values(array_filter($value));
    }

    /**
     * Processes reward data into a format that can be used for distribution.
     *
     * @param array $data
     * @param bool  $isMustang
     * @param bool  $isStaff
     * @param bool  $isClaim
     *
     * @return array
     */
    private function processRewards($data, $isMustang, $isStaff = false, $isClaim = false) {
        if ($isMustang) {
            $assets = createAssetsArray(true);

            if (isset($data['mustang_currency_id'][$data['mustang_id']]) && isset($data['mustang_quantity'][$data['mustang_id']])) {
                foreach ($data['mustang_currency_id'][$data['mustang_id']] as $key => $currency) {
                    if ($data['mustang_quantity'][$data['mustang_id']][$key]) {
                        addAsset($assets, $data['currencies'][$currency], $data['mustang_quantity'][$data['mustang_id']][$key]);
                    }
                }
            } elseif (isset($data['mustang_rewardable_type'][$data['mustang_id']]) && isset($data['mustang_rewardable_id'][$data['mustang_id']]) && isset($data['mustang_rewardable_quantity'][$data['mustang_id']])) {
                $data['mustang_rewardable_id'] = array_map([$this, 'innerNull'], $data['mustang_rewardable_id']);

                foreach ($data['mustang_rewardable_id'][$data['mustang_id']] as $key => $reward) {
                    switch ($data['mustang_rewardable_type'][$data['mustang_id']][$key]) {
                        case 'Currency': if ($data['mustang_rewardable_quantity'][$data['mustang_id']][$key]) {
                            addAsset($assets, $data['currencies'][$reward], $data['mustang_rewardable_quantity'][$data['mustang_id']][$key]);
                        } break;
                        case 'Item': if ($data['mustang_rewardable_quantity'][$data['mustang_id']][$key]) {
                            addAsset($assets, $data['items'][$reward], $data['mustang_rewardable_quantity'][$data['mustang_id']][$key]);
                        } break;
                        case 'LootTable': if ($data['mustang_rewardable_quantity'][$data['mustang_id']][$key]) {
                            addAsset($assets, $data['tables'][$reward], $data['mustang_rewardable_quantity'][$data['mustang_id']][$key]);
                        } break;
                    }
                }
            }

            return $assets;
        } else {
            $assets = createAssetsArray(false);
            // Process the additional rewards
            if (isset($data['rewardable_type']) && $data['rewardable_type']) {
                foreach ($data['rewardable_type'] as $key => $type) {
                    $reward = null;
                    switch ($type) {
                        case 'Item':
                            $reward = Item::find($data['rewardable_id'][$key]);
                            break;
                        case 'Currency':
                            $reward = Currency::find($data['rewardable_id'][$key]);
                            if (!$reward->is_user_owned) {
                                throw new \Exception('Invalid currency selected.');
                            }
                            break;
                        case 'LootTable':
                            if (!$isStaff) {
                                break;
                            }
                            $reward = LootTable::find($data['rewardable_id'][$key]);
                            break;
                        case 'Raffle':
                            if (!$isStaff && !$isClaim) {
                                break;
                            }
                            $reward = Raffle::find($data['rewardable_id'][$key]);
                            break;
                        case 'Geno':
                            // Staff only
                            if (!$isStaff) {
                                break;
                            }
                            $reward = \App\Models\Mustang\GenoPreset::find($data['rewardable_id'][$key]);
                            break;
                        case 'Recipe':
                            // Crafting System extension: staff only
                            if (!$isStaff) {
                                break;
                            }
                            $reward = \App\Models\Recipe\Recipe::where('needs_unlocking', 1)->find($data['rewardable_id'][$key]);
                            break;
                    }
                    if (!$reward) {
                        continue;
                    }
                    addAsset($assets, $reward, $data['quantity'][$key]);
                }
            }

            return $assets;
        }
    }

    /**************************************************************************************************************
     *
     * ATTACHMENT FUNCTIONS
     *
     **************************************************************************************************************/

    /**
     * Creates user attachments for a submission.
     *
     * @param mixed $submission the submission object
     * @param mixed $data       the data for creating the attachments
     * @param mixed $user       the user object
     */
    private function createUserAttachments($submission, $data, $user) {
        $userAssets = createAssetsArray();

        // Attach items. Technically, the user doesn't lose ownership of the item - we're just adding an additional holding field.
        // We're also not going to add logs as this might add unnecessary fluff to the logs and the items still belong to the user.
        if (isset($data['stack_id'])) {
            foreach ($data['stack_id'] as $stackId) {
                $stack = UserItem::with('item')->find($stackId);
                if (!$stack || $stack->user_id != $user->id) {
                    throw new \Exception('Invalid item selected.');
                }
                if (!isset($data['stack_quantity'][$stackId])) {
                    throw new \Exception('Invalid quantity selected.');
                }
                $stack->submission_count += $data['stack_quantity'][$stackId];
                $stack->save();

                addAsset($userAssets, $stack, $data['stack_quantity'][$stackId]);
            }
        }

        // Attach currencies.
        if (isset($data['currency_id'])) {
            foreach ($data['currency_id'] as $holderKey=>$currencyIds) {
                $holder = explode('-', $holderKey);
                $holderType = $holder[0];
                $holderId = $holder[1];

                $holder = User::find($holderId);

                $currencyManager = new CurrencyManager;
                foreach ($currencyIds as $key=>$currencyId) {
                    $currency = Currency::find($currencyId);
                    if (!$currency) {
                        throw new \Exception('Invalid currency selected.');
                    }
                    if ($data['currency_quantity'][$holderKey][$key] < 0) {
                        throw new \Exception('Cannot attach a negative amount of currency.');
                    }
                    if (!$currencyManager->debitCurrency($holder, null, null, null, $currency, $data['currency_quantity'][$holderKey][$key])) {
                        throw new \Exception('Invalid currency/quantity selected.');
                    }

                    addAsset($userAssets, $currency, $data['currency_quantity'][$holderKey][$key]);
                }
            }
        }

        // Get a list of rewards, then create the submission itself
        $missionRewards = createAssetsArray();
        if ($submission->status == 'Pending' && isset($submission->mission_id) && $submission->mission_id) {
            foreach ($submission->mission->rewards as $reward) {
                addAsset($missionRewards, $reward->reward, $reward->quantity);
            }
        }
        $missionRewards = mergeAssetsArrays($missionRewards, $this->processRewards($data, false));

        return [
            'userAssets'     => $userAssets,
            'missionRewards' => $missionRewards,
        ];
    }

    /**
     * Removes the attachments associated with a mission from a submission.
     *
     * @param mixed $submission the submission object
     */
    private function removeMissionAttachments($submission) {
        $assets = $submission->data;
        // Get a list of rewards, then create the submission itself
        $missionRewards = createAssetsArray();
        $missionRewards = mergeAssetsArrays($missionRewards, parseAssetData($assets['rewards']));
        if (isset($submission->mission_id) && $submission->mission_id) {
            foreach ($submission->mission->rewards as $reward) {
                removeAsset($missionRewards, $reward->reward, $reward->quantity);
            }
        }

        return $missionRewards;
    }

    /**
     * Creates mustang attachments for a submission.
     *
     * @param mixed $submission the submission object
     * @param mixed $data       the data for creating mustang attachments
     */
    private function createMustangAttachments($submission, $data) {
        // The mustang identification comes in both the slug field and as mustang IDs
        // that key the reward ID/quantity arrays.
        // We'll need to match mustangs to the rewards for them.
        // First, check if the mustangs are accessible to begin with.
        if (isset($data['slug'])) {
            $mustangs = Mustang::geno(0)->visible()->whereIn('slug', $data['slug'])->get();
            if (count($mustangs) != count($data['slug'])) {
                throw new \Exception('One or more of the selected mustangs do not exist.');
            }
        } else {
            $mustangs = [];
        }

        // Retrieve all reward IDs for mustangs
        $currencyIds = [];
        $itemIds = [];
        $tableIds = [];
        if (isset($data['mustang_currency_id'])) {
            foreach ($data['mustang_currency_id'] as $c) {
                foreach ($c as $currencyId) {
                    $currencyIds[] = $currencyId;
                }
            } // Non-expanded mustang rewards
        } elseif (isset($data['mustang_rewardable_id'])) {
            $data['mustang_rewardable_id'] = array_map([$this, 'innerNull'], $data['mustang_rewardable_id']);
            foreach ($data['mustang_rewardable_id'] as $ckey => $c) {
                foreach ($c as $key => $id) {
                    switch ($data['mustang_rewardable_type'][$ckey][$key]) {
                        case 'Currency': $currencyIds[] = $id;
                            break;
                        case 'Item': $itemIds[] = $id;
                            break;
                        case 'LootTable': $tableIds[] = $id;
                            break;
                    }
                }
            } // Expanded mustang rewards
        }
        array_unique($currencyIds);
        array_unique($itemIds);
        array_unique($tableIds);
        $currencies = Currency::whereIn('id', $currencyIds)->where('is_mustang_owned', 1)->get()->keyBy('id');
        $items = Item::whereIn('id', $itemIds)->get()->keyBy('id');
        $tables = LootTable::whereIn('id', $tableIds)->get()->keyBy('id');

        // Attach mustangs
        foreach ($mustangs as $c) {
            // Users might not pass in clean arrays (may contain redundant data) so we need to clean that up
            $assets = $this->processRewards($data + ['mustang_id' => $c->id, 'currencies' => $currencies, 'items' => $items, 'tables' => $tables], true);

            // Now we have a clean set of assets (redundant data is gone, duplicate entries are merged)
            // so we can attach the mustang to the submission
            SubmissionMustang::create([
                'mustang_id'    => $c->id,
                'submission_id' => $submission->id,
                'data'          => json_encode(getDataReadyAssets($assets)),
            ]);
        }

        return true;
    }

    /**
     * Attaches the human characters the mission will place in a category, replacing any already attached.
     *
     * @param Submission   $submission
     * @param array        $data
     * @param Mission|null $mission
     * @param User         $user
     */
    private function createCharacterAttachments($submission, $data, $mission, $user) {
        $submission->characters()->delete();

        $ids = array_unique(array_filter(array_map('intval', Arr::wrap($data['character_ids'] ?? []))));
        $category = $mission?->characterCategory;
        if (!$ids || !$category) {
            return;
        }
        if (count($ids) > $mission->character_category_limit) {
            throw new \Exception('You can choose up to '.$mission->character_category_limit.' character'.($mission->character_category_limit == 1 ? '' : 's').' for this mission.');
        }
        $characters = Character::where('user_id', $user->id)->whereIn('id', $ids)->get();
        if ($characters->count() != count($ids)) {
            throw new \Exception('You can only choose your own characters.');
        }
        foreach ($characters as $character) {
            if ($character->character_category_id == $category->id) {
                throw new \Exception(e($character->name).' is already in '.e($category->name).'.');
            }
            SubmissionCharacter::create([
                'submission_id'         => $submission->id,
                'character_id'          => $character->id,
                'character_category_id' => $category->id,
            ]);
        }
    }

    /**
     * Removes attachments from a submission.
     *
     * @param mixed $submission the submission object
     */
    private function removeAttachments($submission) {
        // This occurs when a draft is edited or rejected.

        // Return all added items
        $addonData = $submission->data['user'];
        if (isset($addonData['user_items'])) {
            foreach ($addonData['user_items'] as $userItemId => $quantity) {
                $userItemRow = UserItem::find($userItemId);
                if (!$userItemRow) {
                    throw new \Exception('Cannot return an invalid item. ('.$userItemId.')');
                }
                if ($userItemRow->submission_count < $quantity) {
                    throw new \Exception('Cannot return more items than was held. ('.$userItemId.')');
                }
                $userItemRow->submission_count -= $quantity;
                $userItemRow->save();
            }
        }

        // And currencies
        $currencyManager = new CurrencyManager;
        if (isset($addonData['currencies']) && $addonData['currencies']) {
            foreach ($addonData['currencies'] as $currencyId=>$quantity) {
                $currency = Currency::find($currencyId);
                if (!$currency) {
                    throw new \Exception('Cannot return an invalid currency. ('.$currencyId.')');
                }
                if (!$currencyManager->creditCurrency(null, $submission->user, null, null, $currency, $quantity)) {
                    throw new \Exception('Could not return currency to user. ('.$currencyId.')');
                }
            }
        }
    }
}
