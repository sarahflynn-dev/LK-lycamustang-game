<?php

namespace App\Services\Item;

use App\Services\HorseManager;
use App\Services\Service;

class CareService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Care Service
    |--------------------------------------------------------------------------
    |
    | Care items are used up when a horse is fed, watered, groomed or rested on
    | the herd page. Their only setting is which of those they're for.
    |
    */

    /**
     * Retrieves any data that should be used in the item tag editing form.
     *
     * @return array
     */
    public function getEditData() {
        return ['actions' => array_map(fn ($care) => $care['name'], HorseManager::CARE)];
    }

    /**
     * Gets what the item is for.
     *
     * @param \App\Models\Item\ItemTag $tag
     *
     * @return array
     */
    public function getTagData($tag) {
        return ['action' => $tag->data['action'] ?? null];
    }

    /**
     * Saves what the item is for.
     *
     * @param \App\Models\Item\ItemTag $tag
     * @param array                    $data
     *
     * @return bool
     */
    public function updateData($tag, $data) {
        $action = $data['action'] ?? null;
        if (!is_string($action) || !isset(HorseManager::CARE[$action])) {
            $this->setError('error', 'Please pick what the item is for.');

            return false;
        }
        $tag->update(['data' => json_encode(['action' => $action])]);

        return true;
    }
}
