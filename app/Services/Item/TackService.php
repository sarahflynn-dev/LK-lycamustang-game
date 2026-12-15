<?php

namespace App\Services\Item;

use App\Models\Equipment;
use App\Services\EquipmentManager;
use App\Services\Service;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;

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
     * Saves the sizes the item is made in, and the tack's artwork if one is uploaded.
     * The artwork is drawn over a mustang's base artwork when equipped, so it must be the same size.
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
        $tagData = ['sizes' => $sizes];
        $old = $tag->data['image'] ?? null;
        $image = $data['tack_image'] ?? null;
        $remove = !empty($data['remove_tack_image']);
        if ($image) {
            $validator = Validator::make(['image' => $image], ['image' => 'file|mimes:png,webp|max:20480|'.\App\Models\Mustang\MustangImage::artSizeRule()], [
                'image.mimes' => 'Tack artwork must be a PNG or WebP, so the mustang shows through.',
            ] + \App\Models\Mustang\MustangImage::artSizeMessages());
            if ($validator->fails()) {
                $this->setError('error', $validator->errors()->first());

                return false;
            }
            $directory = 'images/data/tack';
            File::ensureDirectoryExists(public_path($directory));
            $name = $tag->item_id.'-tack-'.randomString(10).'.'.$image->extension();
            $image->move(public_path($directory), $name);
            $tagData['image'] = $directory.'/'.$name;
        } elseif ($old && !$remove) {
            $tagData['image'] = $old;
        }
        $tag->update(['data' => json_encode($tagData)]);
        // The old file goes once the new one is saved, or when the artwork is removed
        if ($old && ($image || $remove)) {
            DB::afterCommit(fn () => File::delete(public_path($old)));
        }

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
