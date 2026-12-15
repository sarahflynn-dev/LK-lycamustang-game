<?php

namespace App\Services\Item;

use App\Models\Item\Item;
use App\Models\Rarity;
use App\Models\Species\Species;
use App\Models\Species\Subtype;
use App\Models\User\User;
use App\Services\InventoryManager;
use App\Services\MustangManager;
use App\Services\Service;
use Illuminate\Support\Facades\DB;

class SlotService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Slot Service
    |--------------------------------------------------------------------------
    |
    | Handles the editing and usage of slot type items.
    |
    */

    /**
     * Retrieves any data that should be used in the item tag editing form.
     *
     * @return array
     */
    public function getEditData() {
        return [
            'rarities'   => ['0' => 'Select Rarity'] + Rarity::orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'specieses'  => ['0' => 'Select Species'] + Species::orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'subtypes'   => ['0' => 'Select Subtype'] + Subtype::orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'isGeno'     => true,
        ];
    }

    /**
     * Processes the data attribute of the tag and returns it in the preferred format for edits.
     *
     * @param object $tag
     *
     * @return mixed
     */
    public function getTagData($tag) {
        // fetch data from DB, if there is no data then set to NULL instead
        $mustangData['name'] = $tag->data['name'] ?? null;
        $mustangData['species_id'] = isset($tag->data['species_id']) && $tag->data['species_id'] ? $tag->data['species_id'] : null;
        $mustangData['subtype_id'] = isset($tag->data['subtype_id']) && $tag->data['subtype_id'] ? $tag->data['subtype_id'] : null;
        $mustangData['rarity_id'] = isset($tag->data['rarity_id']) && $tag->data['rarity_id'] ? $tag->data['rarity_id'] : null;
        $mustangData['description'] = isset($tag->data['description']) && $tag->data['description'] ? $tag->data['description'] : null;
        $mustangData['parsed_description'] = parse($mustangData['description']);
        $mustangData['sale_value'] = $tag->data['sale_value'] ?? 0;
        // the switches hate true/false, need to convert boolean to binary
        if (isset($tag->data['is_sellable']) && $tag->data['is_sellable'] == 'true') {
            $mustangData['is_sellable'] = 1;
        } else {
            $mustangData['is_sellable'] = 0;
        }
        if (isset($tag->data['is_tradeable']) && $tag->data['is_tradeable'] == 'true') {
            $mustangData['is_tradeable'] = 1;
        } else {
            $mustangData['is_tradeable'] = 0;
        }
        if (isset($tag->data['is_giftable']) && $tag->data['is_giftable'] == 'true') {
            $mustangData['is_giftable'] = 1;
        } else {
            $mustangData['is_giftable'] = 0;
        }
        if (isset($tag->data['is_visible']) && $tag->data['is_visible'] == 'true') {
            $mustangData['is_visible'] = 1;
        } else {
            $mustangData['is_visible'] = 0;
        }

        return $mustangData;
    }

    /**
     * Processes the data attribute of the tag and returns it in the preferred format for DB storage.
     *
     * @param object $tag
     * @param array  $data
     *
     * @return bool
     */
    public function updateData($tag, $data) {
        // put inputs into an array to transfer to the DB
        $mustangData['name'] = $data['name'] ?? null;
        $mustangData['species_id'] = isset($data['species_id']) && $data['species_id'] ? $data['species_id'] : null;
        $mustangData['subtype_id'] = isset($data['subtype_id']) && $data['subtype_id'] ? $data['subtype_id'] : null;
        $mustangData['rarity_id'] = isset($data['rarity_id']) && $data['rarity_id'] ? $data['rarity_id'] : null;
        $mustangData['description'] = isset($data['description']) && $data['description'] ? $data['description'] : null;
        $mustangData['parsed_description'] = parse($mustangData['description']);
        $mustangData['sale_value'] = $data['sale_value'] ?? 0;
        // if the switch was toggled, set true, if null, set false
        $mustangData['is_sellable'] = isset($data['is_sellable']);
        $mustangData['is_tradeable'] = isset($data['is_tradeable']);
        $mustangData['is_giftable'] = isset($data['is_giftable']);
        $mustangData['is_visible'] = isset($data['is_visible']);

        DB::beginTransaction();

        try {
            // get mustangData array and put it into the 'data' column of the DB for this tag
            $tag->update(['data' => json_encode($mustangData)]);

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Acts upon the item when used from the inventory.
     *
     * @param \App\Models\User\UserItem $stacks
     * @param User                      $user
     * @param array                     $data
     *
     * @return bool
     */
    public function act($stacks, $user, $data) {
        DB::beginTransaction();

        try {
            foreach ($stacks as $key=> $stack) {
                // We don't want to let anyone who isn't the owner of the Geno to use it,
                // so do some validation...
                if ($stack->user_id != $user->id) {
                    throw new \Exception('This item does not belong to you.');
                }

                // Next, try to delete the tag item. If successful, we can start distributing rewards.
                if ((new InventoryManager)->debitStack($stack->user, 'Geno Used', ['data' => ''], $stack, $data['quantities'][$key])) {
                    for ($q = 0; $q < $data['quantities'][$key]; $q++) {
                        // fill an array with the DB contents
                        $mustangData = $stack->item->tag('slot')->data;
                        // set user who is opening the item
                        $mustangData['user_id'] = $user->id;
                        // other vital data that is default
                        $mustangData['name'] ??= 'Geno';
                        $mustangData['transferrable_at'] = null;
                        $mustangData['is_geno'] = 1;
                        // this uses your default Geno image from the MustangManager
                        // see wiki page for documentation on adding a default image switch
                        $mustangData['use_cropper'] = 0;
                        $mustangData['x0'] = null;
                        $mustangData['x1'] = null;
                        $mustangData['y0'] = null;
                        $mustangData['y1'] = null;
                        $mustangData['image'] = null;
                        $mustangData['thumbnail'] = null;
                        $mustangData['artist_id'][0] = null;
                        $mustangData['artist_url'][0] = null;
                        $mustangData['designer_id'][0] = null;
                        $mustangData['designer_url'][0] = null;
                        $mustangData['feature_id'][0] = null;
                        $mustangData['feature_data'][0] = null;

                        // DB has 'true' and 'false' as strings, so need to set them to true/null
                        if ($stack->item->tag('slot')->data['is_sellable'] == 'true') {
                            $mustangData['is_sellable'] = true;
                        } else {
                            $mustangData['is_sellable'] = null;
                        }
                        if ($stack->item->tag('slot')->data['is_tradeable'] == 'true') {
                            $mustangData['is_tradeable'] = true;
                        } else {
                            $mustangData['is_tradeable'] = null;
                        }
                        if ($stack->item->tag('slot')->data['is_giftable'] == 'true') {
                            $mustangData['is_giftable'] = true;
                        } else {
                            $mustangData['is_giftable'] = null;
                        }
                        if ($stack->item->tag('slot')->data['is_visible'] == 'true') {
                            $mustangData['is_visible'] = true;
                        } else {
                            $mustangData['is_visible'] = null;
                        }

                        // Distribute user rewards
                        $charService = new MustangManager;
                        if ($mustang = $charService->createMustang($mustangData, $user, true)) {
                            flash('<a href="'.$mustang->url.'">Geno</a> created successfully.')->success();
                        } else {
                            throw new \Exception('Failed to use Geno.');
                        }
                    }
                }
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }
}
