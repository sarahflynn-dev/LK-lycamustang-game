<?php

namespace App\Services\Item;

use App\Services\PatrolManager;
use App\Services\Service;

class PatrolService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Patrol Item Service
    |--------------------------------------------------------------------------
    |
    | Patrol items are picked when sending a Trail Patrol, and used up. Their
    | settings are what they do and how much.
    |
    */

    /**
     * Retrieves any data that should be used in the item tag editing form.
     *
     * @return array
     */
    public function getEditData() {
        return ['effects' => PatrolManager::ITEM_EFFECTS];
    }

    /**
     * Gets what the item does.
     *
     * @param \App\Models\Item\ItemTag $tag
     *
     * @return array
     */
    public function getTagData($tag) {
        return ['effect' => $tag->data['effect'] ?? null, 'amount' => $tag->data['amount'] ?? null];
    }

    /**
     * Saves what the item does.
     *
     * @param \App\Models\Item\ItemTag $tag
     * @param array                    $data
     *
     * @return bool
     */
    public function updateData($tag, $data) {
        $effect = $data['effect'] ?? null;
        $amount = $data['amount'] ?? null;
        if (!is_string($effect) || !isset(PatrolManager::ITEM_EFFECTS[$effect])) {
            $this->setError('error', 'Please pick what the item does.');

            return false;
        }
        $max = ['stat' => 100, 'rewards' => 500, 'time' => 95][$effect];
        if (!is_scalar($amount) || !ctype_digit((string) $amount) || (int) $amount < 1 || (int) $amount > $max) {
            $this->setError('error', 'Please enter an amount from 1 to '.$max.'.');

            return false;
        }
        $tag->update(['data' => json_encode(['effect' => $effect, 'amount' => (int) $amount])]);

        return true;
    }
}
