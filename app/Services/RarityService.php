<?php

namespace App\Services;

use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangImage;
use App\Models\Mustang\MustangLineageRestriction;
use App\Models\Rarity;
use Illuminate\Support\Facades\DB;

class RarityService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Rarity Service
    |--------------------------------------------------------------------------
    |
    | Handles the creation and editing of rarities.
    |
    */

    /**
     * Creates a new rarity.
     *
     * @param array                 $data
     * @param \App\Models\User\User $user
     *
     * @return bool|Rarity
     */
    public function createRarity($data, $user) {
        DB::beginTransaction();

        try {
            $data = $this->populateData($data);

            $image = null;
            if (isset($data['image']) && $data['image']) {
                $data['hash'] = randomString(10);
                $data['has_image'] = 1;
                $image = $data['image'];
                unset($data['image']);
            } else {
                $data['has_image'] = 0;
            }

            $icon = null;
            if (isset($data['icon']) && $data['icon']) {
                $data['icon_hash'] = randomString(10);
                $data['has_icon'] = 1;
                $icon = $data['icon'];
            } else {
                $data['has_icon'] = 0;
            }
            unset($data['icon']);

            $rarity = Rarity::create($data);
            MustangLineageRestriction::setLevel('rarity', $rarity->id, $data['lineage_restriction'] ?? null);

            if ($image) {
                $this->handleImage($image, $rarity->rarityImagePath, $rarity->rarityImageFileName);
            }
            if ($icon) {
                $this->handleImage($icon, $rarity->rarityImagePath, $rarity->rarityIconFileName);
            }

            return $this->commitReturn($rarity);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Updates a rarity.
     *
     * @param Rarity                $rarity
     * @param array                 $data
     * @param \App\Models\User\User $user
     *
     * @return bool|Rarity
     */
    public function updateRarity($rarity, $data, $user) {
        DB::beginTransaction();

        try {
            // More specific validation
            if (Rarity::where('name', $data['name'])->where('id', '!=', $rarity->id)->exists()) {
                throw new \Exception('The name has already been taken.');
            }

            $data = $this->populateData($data, $rarity);

            $image = null;
            if (isset($data['image']) && $data['image']) {
                $data['has_image'] = 1;
                $data['hash'] = randomString(10);
                $image = $data['image'];
                unset($data['image']);
            }

            $icon = null;
            if (isset($data['icon']) && $data['icon']) {
                // A new icon replaces the old file rather than leaving it behind
                if ($rarity->has_icon) {
                    $this->deleteImage($rarity->rarityImagePath, $rarity->rarityIconFileName);
                }
                $data['has_icon'] = 1;
                $data['icon_hash'] = randomString(10);
                $icon = $data['icon'];
            }
            unset($data['icon']);

            $rarity->update($data);
            MustangLineageRestriction::setLevel('rarity', $rarity->id, $data['lineage_restriction'] ?? null);

            if ($image) {
                $this->handleImage($image, $rarity->rarityImagePath, $rarity->rarityImageFileName);
            }
            if ($icon) {
                $this->handleImage($icon, $rarity->rarityImagePath, $rarity->rarityIconFileName);
            }

            return $this->commitReturn($rarity);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes a rarity.
     *
     * @param Rarity $rarity
     *
     * @return bool
     */
    public function deleteRarity($rarity) {
        DB::beginTransaction();

        try {
            // Check first if mustangs with this rarity exist
            if (MustangImage::where('rarity_id', $rarity->id)->exists() || Mustang::where('rarity_id', $rarity->id)->exists()) {
                throw new \Exception('A mustang or mustang image with this rarity exists. Please change its rarity first.');
            }

            if ($rarity->has_image) {
                $this->deleteImage($rarity->rarityImagePath, $rarity->rarityImageFileName);
            }
            if ($rarity->has_icon) {
                $this->deleteImage($rarity->rarityImagePath, $rarity->rarityIconFileName);
            }
            MustangLineageRestriction::setLevel('rarity', $rarity->id, 0);
            $rarity->delete();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Sorts rarity order.
     *
     * @param array $data
     *
     * @return bool
     */
    public function sortRarity($data) {
        DB::beginTransaction();

        try {
            // explode the sort array and reverse it since the order is inverted
            $sort = array_reverse(explode(',', $data));

            foreach ($sort as $key => $s) {
                Rarity::where('id', $s)->update(['sort' => $key]);
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Processes user input for creating/updating a rarity.
     *
     * @param array  $data
     * @param Rarity $rarity
     *
     * @return array
     */
    private function populateData($data, $rarity = null) {
        if (isset($data['description']) && $data['description']) {
            $data['parsed_description'] = parse($data['description']);
        }

        if (isset($data['color'])) {
            $data['color'] = str_replace('#', '', $data['color']);
        }

        if (isset($data['remove_image'])) {
            if ($rarity && $rarity->has_image && $data['remove_image']) {
                $data['has_image'] = 0;
                $this->deleteImage($rarity->rarityImagePath, $rarity->rarityImageFileName);
            }
            unset($data['remove_image']);
        }

        if (isset($data['remove_icon'])) {
            // Uploading a new icon at the same time wins over removing it
            if ($rarity && $rarity->has_icon && $data['remove_icon'] && empty($data['icon'])) {
                $data['has_icon'] = 0;
                $this->deleteImage($rarity->rarityImagePath, $rarity->rarityIconFileName);
            }
            unset($data['remove_icon']);
        }

        return $data;
    }
}
