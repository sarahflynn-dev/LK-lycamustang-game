<?php

namespace App\Services\Item;

use App\Services\Service;
use App\Services\XpService;

class GalleryAddonService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Gallery Addon Service
    |--------------------------------------------------------------------------
    |
    | Gallery addons are attached to a piece on the gallery form, and give extra
    | XP to one mustang or handler in it. Their only setting is that XP.
    | They're used up when the XP is given; see XpManager.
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
     * Gets the XP the item gives.
     *
     * @param \App\Models\Item\ItemTag $tag
     *
     * @return array
     */
    public function getTagData($tag) {
        return ['xp' => $tag->data['xp'] ?? null];
    }

    /**
     * Saves the XP the item gives.
     *
     * @param \App\Models\Item\ItemTag $tag
     * @param array                    $data
     *
     * @return bool
     */
    public function updateData($tag, $data) {
        $xp = $data['xp'] ?? null;
        if (!is_scalar($xp) || !ctype_digit((string) $xp) || (int) $xp < 1 || (int) $xp > XpService::MAX_XP) {
            $this->setError('error', 'Please enter how much XP the item gives, as a whole number of at least 1.');

            return false;
        }
        $tag->update(['data' => json_encode(['xp' => (int) $xp])]);

        return true;
    }
}
