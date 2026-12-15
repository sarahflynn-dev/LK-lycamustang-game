<?php

namespace App\Services\Item;

use App\Models\Equipment;
use App\Services\EquipmentManager;
use App\Services\Service;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;

class MustangBackgroundService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Mustang Background Service
    |--------------------------------------------------------------------------
    |
    | Handles the editing and usage of backgrounds. Handler backgrounds work the same way.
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
     * Gets the path of the background's artwork.
     *
     * @param \App\Models\Item\ItemTag $tag
     *
     * @return array
     */
    public function getTagData($tag) {
        return ['image' => $tag->data['image'] ?? null];
    }

    /**
     * Saves the background's artwork. The file name changes each time, so that browsers don't show an old one.
     *
     * @param \App\Models\Item\ItemTag $tag
     * @param array                    $data
     *
     * @return bool
     */
    public function updateData($tag, $data) {
        $old = $this->getTagData($tag)['image'];
        $image = $data['background_image'] ?? null;
        if (!$image) {
            if (!$old) {
                $this->setError('error', 'Please upload the background artwork.');
            }

            return (bool) $old;
        }

        // Backgrounds sit behind the mustang's artwork, so they must be exactly the same size
        $validator = Validator::make(['image' => $image], ['image' => 'file|mimes:png,jpg,jpeg,webp|max:20480|'.\App\Models\Mustang\MustangImage::artSizeRule()], [
            'image.mimes' => 'The artwork must be a PNG, JPG or WebP.',
        ] + \App\Models\Mustang\MustangImage::artSizeMessages());
        if ($validator->fails()) {
            $this->setError('error', $validator->errors()->first());

            return false;
        }

        $directory = 'images/data/backgrounds';
        File::ensureDirectoryExists(public_path($directory));
        $name = $tag->item_id.'-'.$tag->tag.'-'.randomString(10).'.'.$image->extension();
        $image->move(public_path($directory), $name);
        $tag->update(['data' => json_encode(['image' => $directory.'/'.$name])]);
        if ($old) {
            DB::afterCommit(fn () => File::delete(public_path($old)));
        }

        return true;
    }

    /**
     * Applies the background when used from the inventory. Only one is used, however many were selected.
     *
     * @param \Illuminate\Support\Collection $stacks
     * @param \App\Models\User\User          $user
     * @param array                          $data
     *
     * @return bool
     */
    public function act($stacks, $user, $data) {
        // Who it goes behind, such as mustang-5
        [$type, $id] = array_pad(explode('-', (string) ($data['wearer'] ?? ''), 2), 2, null);

        $manager = new EquipmentManager;
        if ($manager->applyBackground(Equipment::findWearer($type, $id), $stacks->firstWhere('availableQuantity', '>', 0)?->id, $user)) {
            return true;
        }
        $this->setErrors($manager->errors());

        return false;
    }
}
