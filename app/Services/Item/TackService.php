<?php

namespace App\Services\Item;

use App\Models\Equipment;
use App\Services\EquipmentManager;
use App\Services\Service;

class TackService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Tack Service
    |--------------------------------------------------------------------------
    |
    | Handles the editing and usage of tack. Apparel works the same way.
    |
    */

    /**
     * Retrieves any data that should be used in the item tag editing form.
     *
     * @return array
     */
    public function getEditData() {
        return [];
    }

    /**
     * Gets the sizes the item is made in.
     *
     * @param \App\Models\Item\ItemTag $tag
     *
     * @return array
     */
    public function getTagData($tag) {
        return $tag->data['sizes'] ?? [config('lorekeeper.equipment.types.'.$tag->tag)];
    }

    /**
     * Saves the sizes the item is made in.
     *
     * @param \App\Models\Item\ItemTag $tag
     * @param array                    $data
     *
     * @return bool
     */
    public function updateData($tag, $data) {
        $sizes = array_values(array_intersect(array_keys(config('lorekeeper.equipment.wearers')), (array) ($data['sizes'] ?? [])));
        if (!$sizes) {
            $this->setError('error', 'Please choose at least one size.');

            return false;
        }
        $tag->update(['data' => json_encode(['sizes' => $sizes])]);

        return true;
    }

    /**
     * Equips the item when used from the inventory.
     *
     * @param \Illuminate\Support\Collection $stacks
     * @param \App\Models\User\User          $user
     * @param array                          $data
     *
     * @return bool
     */
    public function act($stacks, $user, $data) {
        // Who will wear it, such as mustang-5
        [$type, $id] = array_pad(explode('-', (string) ($data['wearer'] ?? ''), 2), 2, null);

        $quantities = [];
        foreach ($data['ids'] as $key => $stackId) {
            $quantities[$stackId] = $data['quantities'][$key] ?? 0;
        }

        $manager = new EquipmentManager;
        if ($manager->equip(Equipment::findWearer($type, $id), $quantities, $user)) {
            return true;
        }
        $this->setErrors($manager->errors());

        return false;
    }
}
