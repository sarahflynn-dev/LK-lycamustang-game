<?php

namespace App\Services\WorldExpansion;

use App\Models\Mustang\Mustang;
use App\Models\User\User;
use App\Models\WorldExpansion\Faction;
use App\Models\WorldExpansion\FactionRank;
use App\Models\WorldExpansion\FactionRankMember;
use App\Models\WorldExpansion\FactionType;
use App\Models\WorldExpansion\Figure;
use App\Services\Service;
use DB;

class FactionService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Faction Service
    |--------------------------------------------------------------------------
    |
    | Handles the creation and editing of factions and their types.
    |
    */

    /**
     * Creates a new faction type.
     *
     * @param array $data
     * @param User  $user
     *
     * @return \App\Models\Faction\Type|bool
     */
    public function createFactionType($data, $user) {
        DB::beginTransaction();

        try {
            $data = $this->populateFactionTypeData($data);

            $image = null;
            if (isset($data['image']) && $data['image']) {
                $image = $data['image'];
                unset($data['image']);
            }
            $image_th = null;
            if (isset($data['image_th']) && $data['image_th']) {
                $image_th = $data['image_th'];
                unset($data['image_th']);
            }

            $type = FactionType::create($data);

            if ($image) {
                $type->image_extension = $image->guessExtension();
                $type->update();
                $this->handleImage($image, $type->imagePath, $type->imageFileName, null);
            }
            if ($image_th) {
                $type->thumb_extension = $image_th->guessExtension();
                $type->update();
                $this->handleImage($image_th, $type->imagePath, $type->thumbFileName, null);
            }

            return $this->commitReturn($type);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Updates a type.
     *
     * @param \App\Models\Type\Type $type
     * @param array                 $data
     * @param User                  $user
     *
     * @return \App\Models\Type\Type|bool
     */
    public function updateFactionType($type, $data, $user) {
        DB::beginTransaction();

        try {
            // More specific validation
            if (FactionType::where('name', $data['name'])->where('id', '!=', $type->id)->exists()) {
                throw new \Exception('The singular name has already been taken.');
            }
            if (FactionType::where('names', $data['names'])->where('id', '!=', $type->id)->exists()) {
                throw new \Exception('The plural name has already been taken.');
            }

            $data = $this->populateFactionTypeData($data, $type);

            $image = null;
            if (isset($data['image']) && $data['image']) {
                if (isset($type->image_extension)) {
                    $old = $type->imageFileName;
                } else {
                    $old = null;
                }
                $image = $data['image'];
                unset($data['image']);
            }
            if ($image) {
                $type->image_extension = $image->guessExtension();
                $type->update();
                $this->handleImage($image, $type->imagePath, $type->imageFileName, $old);
            }

            $image_th = null;
            if (isset($data['image_th']) && $data['image_th']) {
                if (isset($type->thumb_extension)) {
                    $old_th = $type->thumbFileName;
                } else {
                    $old_th = null;
                }
                $image_th = $data['image_th'];
                unset($data['image_th']);
            }

            if ($image_th) {
                $type->thumb_extension = $image_th->guessExtension();
                $type->update();
                $this->handleImage($image_th, $type->imagePath, $type->thumbFileName, $old_th);
            }
            $type->update($data);

            return $this->commitReturn($type);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes a type.
     *
     * @param \App\Models\Type\Type $type
     *
     * @return bool
     */
    public function deleteFactionType($type) {
        DB::beginTransaction();

        try {
            if (Faction::where('type_id', $type->id)->exists()) {
                throw new \Exception('Move or delete the factions in this type first.');
            }

            if (isset($type->image_extension)) {
                $this->deleteImage($type->imagePath, $type->imageFileName);
            }
            if (isset($type->thumb_extension)) {
                $this->deleteImage($type->imagePath, $type->thumbFileName);
            }
            if (count($type->factions)) {
                foreach ($type->factions as $faction) {
                    if (isset($faction->image_extension)) {
                        $this->deleteImage($faction->imagePath, $faction->imageFileName);
                    }
                    if (isset($faction->thumb_extension)) {
                        $this->deleteImage($faction->imagePath, $faction->thumbFileName);
                    }
                }
            }
            $type->delete();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Sorts type order.
     *
     * @param array $data
     *
     * @return bool
     */
    public function sortFactionType($data) {
        DB::beginTransaction();

        try {
            // explode the sort array and reverse it since the order is inverted
            $sort = array_reverse(explode(',', $data));

            foreach ($sort as $key => $s) {
                FactionType::where('id', $s)->update(['sort' => $key]);
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /*
    |--------------------------------------------------------------------------
    | Factions
    |--------------------------------------------------------------------------
    |
    */

    /**
     * Creates a new faction.
     *
     * @param array $data
     * @param User  $user
     *
     * @return \App\Models\Faction\Type|bool
     */
    public function createFaction($data, $user) {
        DB::beginTransaction();

        try {
            $data = $this->populateFactionData($data);

            $image = null;
            if (isset($data['image']) && $data['image']) {
                $image = $data['image'];
                unset($data['image']);
            }
            $image_th = null;
            if (isset($data['image_th']) && $data['image_th']) {
                $image_th = $data['image_th'];
                unset($data['image_th']);
            }

            $faction = Faction::create($data);

            if ($image) {
                $faction->image_extension = $image->guessExtension();
                $faction->update();
                $this->handleImage($image, $faction->imagePath, $faction->imageFileName, null);
            }
            if ($image_th) {
                $faction->thumb_extension = $image_th->guessExtension();
                $faction->update();
                $this->handleImage($image_th, $faction->imagePath, $faction->thumbFileName, null);
            }

            return $this->commitReturn($faction);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Updates a faction.
     *
     * @param Faction $faction
     * @param array   $data
     * @param User    $user
     *
     * @return bool|Faction
     */
    public function updateFaction($faction, $data, $user) {
        DB::beginTransaction();

        try {
            // More specific validation
            if (Faction::where('name', $data['name'])->where('id', '!=', $faction->id)->exists()) {
                throw new \Exception('The name has already been taken.');
            }

            (new WorldExpansionService)->updateAttachments($faction, $data);

            $this->updateRanks($faction, $data);

            $data = $this->populateFactionData($data, $faction);

            $image = null;
            if (isset($data['image']) && $data['image']) {
                if (isset($faction->image_extension)) {
                    $old = $faction->imageFileName;
                } else {
                    $old = null;
                }
                $image = $data['image'];
                unset($data['image']);
            }
            if ($image) {
                $faction->image_extension = $image->guessExtension();
                $faction->update();
                $this->handleImage($image, $faction->imagePath, $faction->imageFileName, $old);
            }

            $image_th = null;
            if (isset($data['image_th']) && $data['image_th']) {
                if (isset($faction->thumb_extension)) {
                    $old_th = $faction->thumbFileName;
                } else {
                    $old_th = null;
                }
                $image_th = $data['image_th'];
                unset($data['image_th']);
            }

            if ($image_th) {
                $faction->thumb_extension = $image_th->guessExtension();
                $faction->update();
                $this->handleImage($image_th, $faction->imagePath, $faction->thumbFileName, $old_th);
            }

            $faction->update($data);

            return $this->commitReturn($faction);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes a faction.
     *
     * @param Faction $faction
     *
     * @return bool
     */
    public function deleteFaction($faction) {
        DB::beginTransaction();

        try {
            if ($faction && isset($faction->image_extension)) {
                $this->deleteImage($faction->imagePath, $faction->imageFileName);
            }
            if ($faction && isset($faction->thumb_extension)) {
                $this->deleteImage($faction->imagePath, $faction->thumbFileName);
            }
            $faction->delete();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Sorts type order.
     *
     * @param array $data
     *
     * @return bool
     */
    public function sortFaction($data) {
        DB::beginTransaction();

        try {
            // explode the sort array and reverse it since the order is inverted
            $sort = array_reverse(explode(',', $data));

            foreach ($sort as $key => $s) {
                Faction::where('id', $s)->update(['sort' => $key]);
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Processes user input for creating/updating a type.
     *
     * @param array                 $data
     * @param \App\Models\Type\Type $type
     *
     * @return array
     */
    private function populateFactionTypeData($data, $type = null) {
        if (isset($data['description']) && $data['description']) {
            $data['parsed_description'] = parse($data['description']);
        }
        if (isset($data['name']) && $data['name']) {
            $data['name'] = parse($data['name']);
        }
        if (isset($data['names']) && $data['names']) {
            $data['names'] = parse($data['names']);
        }

        if (isset($data['remove_image'])) {
            if ($type && isset($type->image_extension) && $data['remove_image']) {
                $data['image_extension'] = null;
                $this->deleteImage($type->imagePath, $type->imageFileName);
            }
            unset($data['remove_image']);
        }

        if (isset($data['remove_image_th']) && $data['remove_image_th']) {
            if ($type && isset($type->thumb_extension) && $data['remove_image_th']) {
                $data['thumb_extension'] = null;
                $this->deleteImage($type->imagePath, $type->thumbFileName);
            }
            unset($data['remove_image_th']);
        }

        return $data;
    }

    /**
     * Replaces a faction's ranks and closed-rank members from the edit form.
     * Each rank row carries rank_id[] (its current id, or empty for a new rank);
     * members are posted per current rank id, so reordering or removing rows
     * keeps people in the right rank.
     *
     * @param Faction $faction
     * @param array   $data
     */
    private function updateRanks($faction, $data) {
        $oldIds = $faction->ranks()->pluck('id')->all();
        FactionRankMember::where('faction_id', $faction->id)->delete();
        $faction->ranks()->delete();

        $breakpoints = [];
        $seen = [];
        foreach ((array) ($data['rank_name'] ?? []) as $key => $name) {
            $name = trim((string) $name);
            if ($name === '') {
                throw new \Exception('Each rank needs a name.');
            }
            $isOpen = $data['rank_is_open'][$key] ?? null;
            if (!in_array((string) $isOpen, ['0', '1'], true)) {
                throw new \Exception('Choose whether the rank "'.$name.'" is open.');
            }
            $isOpen = (int) $isOpen;
            $breakpoint = $data['rank_breakpoint'][$key] ?? null;
            $amount = $data['rank_amount'][$key] ?? null;
            if ($isOpen) {
                if (!is_numeric($breakpoint) || $breakpoint < 0) {
                    throw new \Exception('Open ranks need a breakpoint of 0 or more.');
                }
                $breakpoint = (int) $breakpoint;
                if (in_array($breakpoint, $breakpoints)) {
                    throw new \Exception('Rank breakpoints must be unique within the same faction.');
                }
                $breakpoints[] = $breakpoint;
            } elseif (!is_numeric($amount) || $amount < 1) {
                throw new \Exception('Closed ranks must have at least one available position.');
            }

            $rank = FactionRank::create([
                'faction_id'  => $faction->id,
                'sort'        => (int) ($data['rank_sort'][$key] ?? 0),
                'name'        => $name,
                'description' => $data['rank_description'][$key] ?? null,
                'is_open'     => $isOpen,
                'breakpoint'  => $isOpen ? $breakpoint : null,
                'amount'      => $isOpen ? null : (int) $amount,
            ]);

            // Members of a closed rank that already existed
            $oldId = (int) ($data['rank_id'][$key] ?? 0);
            if ($isOpen || !$oldId || !in_array($oldId, $oldIds)) {
                continue;
            }
            $count = 0;
            foreach ((array) ($data['rank_member_type'][$oldId] ?? []) as $memberKey => $type) {
                if (!$type) {
                    continue;
                }
                $field = ['figure' => 'rank_figure_id', 'user' => 'rank_user_id', 'character' => 'rank_character_id', 'handler' => 'rank_handler_id'][$type] ?? null;
                if (!$field) {
                    throw new \Exception('Invalid member type.');
                }
                $memberId = (int) ($data[$field][$oldId][$memberKey] ?? 0);
                if (!$memberId) {
                    throw new \Exception('Please choose a member for each filled position in "'.$name.'".');
                }
                $member = match ($type) {
                    'figure'    => Figure::find($memberId),
                    'user'      => User::find($memberId),
                    'character' => Mustang::find($memberId),
                    'handler'   => \App\Models\Character\Character::find($memberId),
                };
                if (!$member || $member->faction_id != $faction->id) {
                    throw new \Exception('Rank members must belong to this faction.');
                }
                if (isset($seen[$type.$memberId])) {
                    throw new \Exception('Can\'t add the same member to two different positions!');
                }
                $seen[$type.$memberId] = true;
                if (++$count > $rank->amount) {
                    throw new \Exception('"'.$name.'" only has '.$rank->amount.' position'.($rank->amount == 1 ? '' : 's').'.');
                }
                FactionRankMember::create(['faction_id' => $faction->id, 'rank_id' => $rank->id, 'member_type' => $type, 'member_id' => $memberId]);
            }
        }
    }

    /**
     * Processes user input for creating/updating a faction.
     *
     * @param array   $data
     * @param Faction $faction
     *
     * @return array
     */
    private function populateFactionData($data, $faction = null) {
        $saveData['description'] = $data['description'] ?? null;
        if (isset($data['description']) && $data['description']) {
            $saveData['parsed_description'] = parse($data['description']);
        }
        $saveData['summary'] = $data['summary'] ?? null;

        if (isset($data['name']) && $data['name']) {
            $saveData['name'] = parse($data['name']);
        }
        $saveData['is_active'] = isset($data['is_active']);

        $saveData['image'] = $data['image'] ?? null;
        $saveData['image_th'] = $data['image_th'] ?? null;

        $saveData['is_character_faction'] = isset($data['character_faction']);
        $saveData['is_user_faction'] = isset($data['user_faction']);
        $saveData['is_handler_faction'] = isset($data['handler_faction']);

        $saveData['display_style'] = $data['style'] ?? 0;

        $saveData['type_id'] = $data['type_id'];
        if (!isset($data['type_id']) || !FactionType::find($data['type_id'])) {
            throw new \Exception('Please choose a faction type.');
        }
        $saveData['parent_id'] = isset($data['parent_id']) && $data['parent_id'] ? (int) $data['parent_id'] : null;
        if ($saveData['parent_id']) {
            // The parent must exist and can't be this faction or one inside it.
            $parent = Faction::find($saveData['parent_id']);
            if (!$parent) {
                throw new \Exception('That parent faction doesn\'t exist.');
            }
            for ($check = $parent, $i = 0; $check && $i < 100; $check = $check->parent_id ? Faction::find($check->parent_id) : null, $i++) {
                if ($faction && $check->id == $faction->id) {
                    throw new \Exception('A faction can\'t be inside itself.');
                }
            }
        }

        if (isset($data['remove_image'])) {
            if ($faction && isset($faction->image_extension) && $data['remove_image']) {
                $saveData['image_extension'] = null;
                $this->deleteImage($faction->imagePath, $faction->imageFileName);
            }
            unset($data['remove_image']);
        }

        if (isset($data['remove_image_th']) && $data['remove_image_th']) {
            if ($faction && isset($faction->thumb_extension) && $data['remove_image_th']) {
                $saveData['thumb_extension'] = null;
                $this->deleteImage($faction->imagePath, $faction->thumbFileName);
            }
            unset($data['remove_image_th']);
        }

        return $saveData;
    }
}
