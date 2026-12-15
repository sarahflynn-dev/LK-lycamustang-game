<?php

namespace App\Services\Item;

use App\Services\Service;

class BreedingTagService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Breeding Tag Service
    |--------------------------------------------------------------------------
    |
    | Breeding tags (Passing, Twin, Triplet and Wildcard) have no settings.
    | Their items are picked on My Facility's breeding form; see BreedingManager.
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
     * Processes the data attribute of the tag and returns it in the preferred format.
     *
     * @param \App\Models\Item\ItemTag $tag
     *
     * @return array
     */
    public function getTagData($tag) {
        return [];
    }

    /**
     * Breeding tags have nothing to save.
     *
     * @param \App\Models\Item\ItemTag $tag
     * @param array                    $data
     *
     * @return bool
     */
    public function updateData($tag, $data) {
        return true;
    }
}
