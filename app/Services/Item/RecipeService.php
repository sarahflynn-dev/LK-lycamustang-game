<?php

namespace App\Services\Item;

use App\Models\Recipe\Recipe;
use App\Models\User\UserRecipe;
use App\Services\InventoryManager;
use App\Services\RecipeService as RecipeGiver;
use App\Services\Service;
use Illuminate\Support\Facades\DB;

class RecipeService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Recipe Item Service
    |--------------------------------------------------------------------------
    |
    | Handles items with the Recipe tag, which teach a recipe when used
    | (Crafting System extension).
    |
    */

    /**
     * Retrieves any data that should be used in the item tag editing form.
     *
     * @return array
     */
    public function getEditData() {
        return [
            'recipes' => Recipe::where('needs_unlocking', 1)->orderBy('name')->pluck('name', 'id'),
        ];
    }

    /**
     * Processes the data attribute of the tag and returns it in the preferred format.
     *
     * @param \App\Models\Item\ItemTag $tag
     *
     * @return array ['all' => bool, 'recipes' => ids]
     */
    public function getTagData($tag) {
        $data = $tag->data ?: [];

        return [
            'all'     => !empty($data['all_recipes']),
            'recipes' => array_map('intval', array_keys($data['recipes'] ?? [])),
        ];
    }

    /**
     * Processes the data attribute of the tag and saves it.
     *
     * @param \App\Models\Item\ItemTag $tag
     * @param array                    $data
     *
     * @return bool
     */
    public function updateData($tag, $data) {
        DB::beginTransaction();

        try {
            if (!empty($data['all_recipes'])) {
                $assets = ['all_recipes' => 1];
            } else {
                $ids = array_unique(array_map('intval', array_filter((array) ($data['recipe_ids'] ?? []))));
                $recipes = Recipe::whereIn('id', $ids)->where('needs_unlocking', 1)->pluck('id');
                if (count($recipes) != count($ids)) {
                    throw new \Exception('Only recipes that need unlocking can be taught by an item.');
                }
                $assets = ['recipes' => $recipes->mapWithKeys(fn ($id) => [$id => 1])->all()];
            }
            $tag->update(['data' => json_encode($assets)]);

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Lists the recipes this item could still teach the user.
     *
     * @param \App\Models\Item\ItemTag $tag
     * @param \App\Models\User\User    $user
     *
     * @return \Illuminate\Support\Collection
     */
    public function options($tag, $user) {
        $data = $this->getTagData($tag);
        $query = Recipe::where('needs_unlocking', 1)->where('is_visible', 1)
            ->whereNotIn('id', UserRecipe::where('user_id', $user->id)->select('recipe_id'));
        if (!$data['all']) {
            $query->whereIn('id', $data['recipes'] ?: [0]);
        }

        return $query->orderBy('name')->get();
    }

    /**
     * Uses the items: each one teaches a random recipe the user doesn't know yet.
     *
     * @param \Illuminate\Support\Collection $stacks
     * @param \App\Models\User\User          $user
     * @param array                          $data
     *
     * @return bool
     */
    public function act($stacks, $user, $data) {
        DB::beginTransaction();

        try {
            $learned = [];
            foreach ($stacks as $key => $stack) {
                if ($stack->user_id != $user->id) {
                    throw new \Exception('This item does not belong to you.');
                }
                $quantity = (int) ($data['quantities'][$key] ?? 0);
                if ($quantity < 1) {
                    continue;
                }
                if ($quantity > $stack->availableQuantity) {
                    throw new \Exception('You don\'t have that many '.$stack->item->name.' free to use.');
                }
                $tag = $stack->item->tag('recipe');
                $options = $this->options($tag, $user)->whereNotIn('id', array_keys($learned))->values();
                if ($options->count() < $quantity) {
                    throw new \Exception($options->count() ? 'You can only learn '.$options->count().' more recipe'.($options->count() == 1 ? '' : 's').' from '.$stack->item->name.'.' : 'You already know every recipe '.$stack->item->name.' can teach.');
                }
                if (!(new InventoryManager)->debitStack($user, 'Recipe Learned', ['data' => 'Used to learn a recipe'], $stack, $quantity)) {
                    throw new \Exception('Failed to use the item.');
                }
                foreach ($options->shuffle()->take($quantity) as $recipe) {
                    if (!(new RecipeGiver)->creditRecipe($user, $user, 'Learned from Item', ['data' => 'Learned from '.$stack->item->name], $recipe)) {
                        throw new \Exception('Failed to learn the recipe.');
                    }
                    $learned[$recipe->id] = $recipe->displayName;
                }
            }
            if ($learned) {
                flash('You learned: '.implode(', ', $learned).'.')->success();
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }
}
