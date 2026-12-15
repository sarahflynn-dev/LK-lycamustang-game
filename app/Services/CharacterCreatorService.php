<?php

namespace App\Services;

use App\Models\CharacterCreator\CharacterCreator;
use App\Models\CharacterCreator\CreatorResult;
use App\Models\CharacterCreator\Layer;
use App\Models\CharacterCreator\LayerGroup;
use App\Models\CharacterCreator\LayerOption;
use App\Models\Currency\Currency;
use App\Models\Item\Item;
use Illuminate\Support\Facades\DB;

class CharacterCreatorService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Character Creator Service (Character Creator extension by Cylunny)
    |--------------------------------------------------------------------------
    |
    | Handles staff editing of creators, their layer groups, options and layers.
    | Lists are shown top first; sort 0 is the bottom of the stack.
    |
    */

    /**********************************************************************************************

        CREATORS

    **********************************************************************************************/

    /**
     * Creates or updates a creator.
     *
     * @param CharacterCreator|null $creator
     * @param array                 $data
     * @param \App\Models\User\User $user
     *
     * @return bool|CharacterCreator
     */
    public function saveCreator($creator, $data, $user) {
        DB::beginTransaction();

        try {
            $cost = (int) ($data['cost'] ?? 0);
            $currencyId = $data['currency_id'] ?? null ?: null;
            $itemId = $data['item_id'] ?? null ?: null;
            if ($currencyId && $itemId) {
                throw new \Exception('Choose either a currency or an item for the cost, not both.');
            }
            if ($cost > 0 && !$currencyId && !$itemId) {
                throw new \Exception('Choose a currency or an item for the cost, or set the cost to 0.');
            }
            if ($currencyId && !Currency::where('is_user_owned', 1)->where('id', $currencyId)->exists()) {
                throw new \Exception('Choose a currency members can own.');
            }
            if ($itemId && !Item::where('id', $itemId)->exists()) {
                throw new \Exception('Choose a valid item.');
            }

            $fields = [
                'name'                     => $data['name'],
                'description'              => $data['description'] ?? null,
                'parsed_description'       => !empty($data['description']) ? parse($data['description']) : null,
                'cost'                     => $cost,
                'currency_id'              => $cost ? $currencyId : null,
                'item_id'                  => $cost ? $itemId : null,
                'artist_credit'            => $data['artist_credit'] ?? null,
                'is_visible'               => !empty($data['is_visible']),
                'allow_character_creation' => !empty($data['allow_character_creation']),
            ];
            $isNew = !$creator;
            if ($isNew) {
                $creator = CharacterCreator::create($fields + ['sort' => (int) CharacterCreator::max('sort') + 1]);
            } else {
                $creator->update($fields);
            }

            if (!empty($data['remove_image']) && $creator->image_hash) {
                $this->deleteFileOnCommit($creator->imagePath.'/'.$creator->imageFileName);
                $creator->update(['image_hash' => null, 'image_extension' => null]);
            }
            if (!empty($data['image'])) {
                $this->storeImage($creator, $data['image']);
            }

            $this->logAdminAction($user, ($isNew ? 'Created' : 'Edited').' Character Creator', ($isNew ? 'Created ' : 'Edited ').$creator->displayName);

            return $this->commitReturn($creator);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes a creator and everything in it. Pictures members made with it stay.
     *
     * @param CharacterCreator      $creator
     * @param \App\Models\User\User $user
     *
     * @return bool
     */
    public function deleteCreator($creator, $user) {
        DB::beginTransaction();

        try {
            foreach ($creator->layerGroups as $group) {
                $this->removeGroup($group);
            }
            if ($creator->image_hash) {
                $this->deleteFileOnCommit($creator->imagePath.'/'.$creator->imageFileName);
            }
            CreatorResult::where('character_creator_id', $creator->id)->update(['character_creator_id' => null]);
            $this->logAdminAction($user, 'Deleted Character Creator', 'Deleted '.e($creator->name));
            $creator->delete();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Sorts creators.
     *
     * @param string $data comma-separated ids, first shown first
     *
     * @return bool
     */
    public function sortCreators($data) {
        return $this->sortWithin(CharacterCreator::query(), $data);
    }

    /**********************************************************************************************

        LAYER GROUPS

    **********************************************************************************************/

    /**
     * Creates or updates a layer group.
     *
     * @param LayerGroup|null  $group
     * @param CharacterCreator $creator
     * @param array            $data
     *
     * @return bool|LayerGroup
     */
    public function saveGroup($group, $creator, $data) {
        DB::beginTransaction();

        try {
            $fields = [
                'name'               => $data['name'],
                'description'        => $data['description'] ?? null,
                'parsed_description' => !empty($data['description']) ? parse($data['description']) : null,
                'is_mandatory'       => !empty($data['is_mandatory']),
            ];
            if ($group) {
                $group->update($fields);
            } else {
                // New groups go on top
                $group = LayerGroup::create($fields + [
                    'character_creator_id' => $creator->id,
                    'sort'                 => (int) LayerGroup::where('character_creator_id', $creator->id)->max('sort') + 1,
                ]);
            }

            return $this->commitReturn($group);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes a layer group and its options.
     *
     * @param LayerGroup $group
     *
     * @return bool
     */
    public function deleteGroup($group) {
        DB::beginTransaction();

        try {
            $this->removeGroup($group);

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Sorts a creator's groups.
     *
     * @param CharacterCreator $creator
     * @param string           $data    comma-separated ids, top first
     *
     * @return bool
     */
    public function sortGroups($creator, $data) {
        return $this->sortWithin(LayerGroup::where('character_creator_id', $creator->id), $data);
    }

    /**********************************************************************************************

        LAYER OPTIONS

    **********************************************************************************************/

    /**
     * Creates or updates a layer option.
     *
     * @param LayerOption|null $option
     * @param LayerGroup       $group
     * @param array            $data
     *
     * @return bool|LayerOption
     */
    public function saveOption($option, $group, $data) {
        DB::beginTransaction();

        try {
            $fields = [
                'name'               => $data['name'],
                'description'        => $data['description'] ?? null,
                'parsed_description' => !empty($data['description']) ? parse($data['description']) : null,
            ];
            if ($option) {
                $option->update($fields);
            } else {
                $option = LayerOption::create($fields + [
                    'layer_group_id' => $group->id,
                    'sort'           => (int) LayerOption::where('layer_group_id', $group->id)->min('sort'),
                ]);
            }

            return $this->commitReturn($option);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes a layer option and its layers.
     *
     * @param LayerOption $option
     *
     * @return bool
     */
    public function deleteOption($option) {
        DB::beginTransaction();

        try {
            $this->removeOption($option);

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Sorts a group's options.
     *
     * @param LayerGroup $group
     * @param string     $data  comma-separated ids, first shown first
     *
     * @return bool
     */
    public function sortOptions($group, $data) {
        return $this->sortWithin(LayerOption::where('layer_group_id', $group->id), $data);
    }

    /**********************************************************************************************

        LAYERS

    **********************************************************************************************/

    /**
     * Creates or updates a layer.
     *
     * @param Layer|null  $layer
     * @param LayerOption $option
     * @param array       $data
     *
     * @return bool|Layer
     */
    public function saveLayer($layer, $option, $data) {
        DB::beginTransaction();

        try {
            if (!$layer && empty($data['image'])) {
                throw new \Exception('Upload an image for the layer.');
            }
            if ($data['type'] == 'lines' && Layer::where('layer_option_id', $option->id)->where('type', 'lines')->where('id', '!=', $layer?->id ?? 0)->exists()) {
                throw new \Exception('An option can only have one line layer.');
            }
            if (!empty($data['image'])) {
                [$width, $height] = getimagesize($data['image']->getPathname()) ?: [0, 0];
                if ($width < 1 || $height < 1 || $width > 3000 || $height > 3000) {
                    throw new \Exception('Layer images can be up to 3000 by 3000 pixels.');
                }
                if (($first = Layer::whereNotNull('image_hash')->whereHas('layerOption.layerGroup', fn ($q) => $q->where('character_creator_id', $option->layerGroup->character_creator_id))->where('id', '!=', $layer?->id ?? 0)->first())
                    && ($size = @getimagesize($first->imageFilePath)) && [$size[0], $size[1]] != [$width, $height]) {
                    throw new \Exception('Every layer in a creator must be the same size, '.$size[0].' by '.$size[1].' pixels. This one is '.$width.' by '.$height.'.');
                }
            }

            $name = $data['name'] ?? null;
            if (!$name && !empty($data['image'])) {
                $name = mb_substr(pathinfo($data['image']->getClientOriginalName(), PATHINFO_FILENAME), 0, 100);
            }
            $fields = ['name' => $name ?: ucfirst($data['type']).' layer', 'type' => $data['type']];

            if ($layer) {
                $layer->update($fields);
            } else {
                // New layers go on top
                $layer = Layer::create($fields + [
                    'layer_option_id' => $option->id,
                    'sort'            => (int) Layer::where('layer_option_id', $option->id)->max('sort') + 1,
                ]);
            }
            if (!empty($data['image'])) {
                $this->storeImage($layer, $data['image']);
            }

            return $this->commitReturn($layer);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes a layer.
     *
     * @param Layer $layer
     *
     * @return bool
     */
    public function deleteLayer($layer) {
        DB::beginTransaction();

        try {
            $this->removeLayer($layer);

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Sorts an option's layers.
     *
     * @param LayerOption $option
     * @param string      $data   comma-separated ids, top first
     *
     * @return bool
     */
    public function sortLayers($option, $data) {
        return $this->sortWithin(Layer::where('layer_option_id', $option->id), $data);
    }

    /**********************************************************************************************

        HELPERS

    **********************************************************************************************/

    /**
     * Sorts rows, only touching those the query allows.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string                                $data  comma-separated ids, first shown first
     *
     * @return bool
     */
    private function sortWithin($query, $data) {
        DB::beginTransaction();

        try {
            foreach (array_reverse(explode(',', (string) $data)) as $key => $id) {
                (clone $query)->where('id', (int) $id)->update(['sort' => $key]);
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Saves an uploaded image, named by its real type rather than the uploaded file's name.
     *
     * @param CharacterCreator|Layer        $model
     * @param \Illuminate\Http\UploadedFile $image
     */
    private function storeImage($model, $image) {
        $extension = strtolower((string) $image->guessExtension());
        $allowed = $model instanceof Layer ? ['png', 'gif'] : ['png', 'jpg', 'jpeg', 'gif', 'webp'];
        if (!in_array($extension, $allowed)) {
            throw new \Exception('That image type isn\'t allowed.');
        }
        if ($model->image_hash) {
            $this->deleteFileOnCommit($model->imagePath.'/'.$model->imageFileName);
        }
        $model->update(['image_hash' => randomString(10), 'image_extension' => $extension]);
        if (!$this->handleImage($image, $model->imagePath, $model->imageFileName)) {
            throw new \Exception('Failed to save the image.');
        }
    }

    /**
     * Deletes a file once the changes are saved.
     *
     * @param string $path
     */
    private function deleteFileOnCommit($path) {
        DB::afterCommit(function () use ($path) {
            if (file_exists($path)) {
                unlink($path);
            }
        });
    }

    /**
     * @param LayerGroup $group
     */
    private function removeGroup($group) {
        foreach ($group->layerOptions as $option) {
            $this->removeOption($option);
        }
        $group->delete();
    }

    /**
     * @param LayerOption $option
     */
    private function removeOption($option) {
        foreach ($option->layers as $layer) {
            $this->removeLayer($layer);
        }
        $option->delete();
    }

    /**
     * @param Layer $layer
     */
    private function removeLayer($layer) {
        if ($layer->image_hash) {
            $this->deleteFileOnCommit($layer->imageFilePath);
        }
        $layer->delete();
    }
}
