<?php

namespace App\Services;

use App\Facades\Notifications;
use App\Models\Currency\Currency;
use App\Models\Item\Item;
use App\Models\Item\ItemCategory;
use App\Models\Item\ItemTag;
use App\Models\Mission\MissionReward;
use App\Models\Recipe\Recipe;
use App\Models\Recipe\RecipeIngredient;
use App\Models\Recipe\RecipeLimit;
use App\Models\User\User;
use App\Models\User\UserRecipe;
use App\Models\User\UserRecipeLog;
use Illuminate\Support\Facades\DB;

class RecipeService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Recipe Service
    |--------------------------------------------------------------------------
    |
    | Handles creating and editing recipes, and giving them to users
    | (Crafting System extension).
    |
    */

    /**
     * Creates a recipe.
     *
     * @param array                 $data
     * @param \App\Models\User\User $user
     *
     * @return bool|Recipe
     */
    public function createRecipe($data, $user) {
        DB::beginTransaction();

        try {
            $data = $this->populateData($data);
            $image = $data['image'] ?? null;
            unset($data['image']);
            $data['has_image'] = $image ? 1 : 0;
            $data['hash'] = randomString(10);

            $recipe = Recipe::create($data);
            $this->populateParts($recipe, $data);
            if ($image) {
                $this->handleImage($image, $recipe->imagePath, $recipe->imageFileName);
            }

            $this->logAdminAction($user, 'Created Recipe', 'Created '.$recipe->displayName);

            return $this->commitReturn($recipe);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Updates a recipe.
     *
     * @param Recipe                $recipe
     * @param array                 $data
     * @param \App\Models\User\User $user
     *
     * @return bool|Recipe
     */
    public function updateRecipe($recipe, $data, $user) {
        DB::beginTransaction();

        try {
            if (Recipe::where('name', $data['name'])->where('id', '!=', $recipe->id)->exists()) {
                throw new \Exception('The name has already been taken.');
            }
            $data = $this->populateData($data, $recipe);
            $image = $data['image'] ?? null;
            unset($data['image']);
            if ($image) {
                if ($recipe->has_image) {
                    $this->deleteImage($recipe->imagePath, $recipe->imageFileName);
                }
                $data['has_image'] = 1;
                $data['hash'] = randomString(10);
            }

            $recipe->update($data);
            $this->populateParts($recipe, $data);
            if ($image) {
                $this->handleImage($image, $recipe->imagePath, $recipe->imageFileName);
            }

            $this->logAdminAction($user, 'Updated Recipe', 'Updated '.$recipe->displayName);

            return $this->commitReturn($recipe);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes a recipe. Refused while anyone knows it or anything hands it out.
     *
     * @param Recipe                $recipe
     * @param \App\Models\User\User $user
     *
     * @return bool
     */
    public function deleteRecipe($recipe, $user) {
        DB::beginTransaction();

        try {
            if (UserRecipe::where('recipe_id', $recipe->id)->exists()) {
                throw new \Exception('Someone has unlocked this recipe, so it can\'t be deleted. You can hide it instead.');
            }
            if ($where = $this->whereGiven($recipe)) {
                throw new \Exception('This recipe is still used by '.$where.'. Remove it there first.');
            }

            if ($recipe->has_image) {
                $this->deleteImage($recipe->imagePath, $recipe->imageFileName);
            }
            $recipe->ingredients()->delete();
            $recipe->limits()->delete();
            UserRecipeLog::where('recipe_id', $recipe->id)->delete();
            $this->logAdminAction($user, 'Deleted Recipe', 'Deleted '.$recipe->name);
            $recipe->delete();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Grants recipes to users.
     *
     * @param array                 $data
     * @param \App\Models\User\User $staff
     *
     * @return bool|int the number of recipes newly unlocked
     */
    public function grantRecipes($data, $staff) {
        DB::beginTransaction();

        try {
            $ids = array_unique(array_filter((array) ($data['names'] ?? [])));
            $users = User::whereIn('id', $ids)->get();
            if (!count($ids) || count($users) != count($ids)) {
                throw new \Exception('Choose at least one valid user.');
            }
            $recipeIds = array_unique(array_filter((array) ($data['recipe_ids'] ?? [])));
            $recipes = Recipe::whereIn('id', $recipeIds)->get();
            if (!count($recipeIds) || count($recipes) != count($recipeIds)) {
                throw new \Exception('Choose at least one valid recipe.');
            }

            $given = 0;
            foreach ($users as $user) {
                foreach ($recipes as $recipe) {
                    if (!$this->creditRecipe($staff, $user, 'Staff Grant', ['data' => $data['data'] ?? null], $recipe)) {
                        throw new \Exception('Failed to give '.$recipe->name.' to '.$user->name.'.');
                    }
                    if ($this->lastCreditNew) {
                        $given++;
                        Notifications::create('RECIPE_GRANT', $user, [
                            'recipe_name' => e($recipe->name),
                            'recipe_url'  => $recipe->url,
                            'sender_url'  => $staff->url,
                            'sender_name' => e($staff->name),
                        ]);
                    }
                }
            }
            $this->logAdminAction($staff, 'Recipe Grant', 'Granted '.$recipes->pluck('name')->implode(', ').' to '.$users->pluck('name')->implode(', '));

            return $this->commitReturn($given);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Whether the last creditRecipe call unlocked something new.
     *
     * @var bool
     */
    public $lastCreditNew = false;

    /**
     * Unlocks a recipe for a user. A recipe they already know is skipped, not an error,
     * so a reward or box that includes it still pays out the rest.
     *
     * @param \App\Models\User\User|null $sender
     * @param \App\Models\User\User      $recipient
     * @param string                     $type
     * @param array|string|null          $data
     * @param Recipe|int                 $recipe
     *
     * @return bool
     */
    public function creditRecipe($sender, $recipient, $type, $data, $recipe) {
        $this->lastCreditNew = false;
        DB::beginTransaction();

        try {
            if (is_numeric($recipe)) {
                $recipe = Recipe::find($recipe);
            }
            if (!$recipe || !$recipient) {
                throw new \Exception('Invalid recipe or recipient.');
            }
            if (!$recipe->needs_unlocking || UserRecipe::where('user_id', $recipient->id)->where('recipe_id', $recipe->id)->exists()) {
                return $this->commitReturn(true);
            }

            UserRecipe::create(['user_id' => $recipient->id, 'recipe_id' => $recipe->id]);
            $note = is_array($data) ? ($data['data'] ?? null) : $data;
            $note = $note ? mb_substr(strip_tags($note), 0, 400) : null;
            UserRecipeLog::create([
                'recipe_id'    => $recipe->id,
                'sender_id'    => $sender?->id,
                'recipient_id' => $recipient->id,
                'log_type'     => $type,
                'log'          => mb_substr($type.($note ? ' ('.$note.')' : ''), 0, 500),
                'data'         => $note,
            ]);
            $this->lastCreditNew = true;

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Finds what still hands out or needs a recipe, for deletion checks.
     *
     * @param Recipe $recipe
     *
     * @return string|null
     */
    public function whereGiven($recipe) {
        if (RecipeLimit::where('limit_type', 'Recipe')->where('limit_id', $recipe->id)->exists()) {
            return 'another recipe\'s requirements';
        }
        if (MissionReward::where('rewardable_type', 'Recipe')->where('rewardable_id', $recipe->id)->exists()) {
            return 'a mission\'s rewards';
        }
        foreach (Recipe::where('id', '!=', $recipe->id)->whereNotNull('output')->get() as $other) {
            if (isset((json_decode($other->output, true) ?: [])['recipes'][$recipe->id])) {
                return 'the rewards of '.$other->name;
            }
        }
        foreach (ItemTag::whereIn('tag', ['box', 'recipe'])->get() as $tag) {
            if (isset(($tag->data ?: [])['recipes'][$recipe->id])) {
                return 'the '.$tag->tag.' tag on '.($tag->item->name ?? 'an item');
            }
        }

        return null;
    }

    /**
     * Prepares the recipe's own fields.
     *
     * @param array       $data
     * @param Recipe|null $recipe
     *
     * @return array
     */
    private function populateData($data, $recipe = null) {
        $data['parsed_description'] = isset($data['description']) && $data['description'] ? parse($data['description']) : null;
        $data['needs_unlocking'] = !empty($data['needs_unlocking']) ? 1 : 0;
        $data['is_visible'] = !empty($data['is_visible']) ? 1 : 0;

        if (!empty($data['remove_image']) && $recipe && $recipe->has_image && empty($data['image'])) {
            $this->deleteImage($recipe->imagePath, $recipe->imageFileName);
            $data['has_image'] = 0;
        }
        unset($data['remove_image']);

        return $data;
    }

    /**
     * Replaces a recipe's ingredients, rewards and requirements from the form.
     *
     * @param Recipe $recipe
     * @param array  $data
     */
    private function populateParts($recipe, $data) {
        // Ingredients
        $ingredients = [];
        foreach ((array) ($data['ingredient_type'] ?? []) as $key => $type) {
            if (!$type) {
                continue;
            }
            if (!isset(RecipeIngredient::TYPES[$type])) {
                throw new \Exception('Invalid ingredient type.');
            }
            $ids = array_values(array_unique(array_map('intval', array_filter((array) ($data['ingredient_data'][$key] ?? [])))));
            $quantity = (int) ($data['ingredient_quantity'][$key] ?? 0);
            if (!count($ids)) {
                throw new \Exception('Choose what each ingredient is.');
            }
            if ($quantity < 1) {
                throw new \Exception('Each ingredient needs a quantity of at least 1.');
            }
            if (in_array($type, ['Item', 'Category', 'Currency']) && count($ids) > 1) {
                $ids = [$ids[0]];
            }
            $found = match ($type) {
                'Item', 'MultiItem'         => Item::whereIn('id', $ids)->count(),
                'Category', 'MultiCategory' => ItemCategory::whereIn('id', $ids)->count(),
                'Currency'                  => Currency::whereIn('id', $ids)->where('is_user_owned', 1)->count(),
            };
            if ($found != count($ids)) {
                throw new \Exception('One of the ingredients isn\'t valid. Currencies must be ones users can hold.');
            }
            $ingredients[] = ['ingredient_type' => $type, 'ingredient_data' => json_encode($ids), 'quantity' => $quantity];
        }
        if (!count($ingredients)) {
            throw new \Exception('Add at least one ingredient.');
        }
        $recipe->ingredients()->delete();
        foreach ($ingredients as $ingredient) {
            $recipe->ingredients()->create($ingredient);
        }

        // Rewards
        $assets = createAssetsArray();
        foreach ((array) ($data['rewardable_type'] ?? []) as $key => $type) {
            if (!$type) {
                continue;
            }
            $class = match ($type) {
                'Item'      => Item::class,
                'Currency'  => Currency::class,
                'LootTable' => \App\Models\Loot\LootTable::class,
                'Raffle'    => \App\Models\Raffle\Raffle::class,
                'Recipe'    => Recipe::class,
                default     => null,
            };
            $asset = $class ? $class::find($data['rewardable_id'][$key] ?? null) : null;
            $quantity = (int) ($data['quantity'][$key] ?? 0);
            if (!$asset || $quantity < 1) {
                throw new \Exception('Each reward needs something chosen and a quantity of at least 1.');
            }
            if ($type == 'Currency' && !$asset->is_user_owned) {
                throw new \Exception('Rewards can only use currencies users can hold.');
            }
            if ($type == 'Recipe' && $asset->id == $recipe->id) {
                throw new \Exception('A recipe can\'t reward itself.');
            }
            addAsset($assets, $asset, $quantity);
        }
        $output = getDataReadyAssets($assets);
        if (!count(array_filter($output))) {
            throw new \Exception('Add at least one reward.');
        }

        // Requirements
        $limits = [];
        if (!empty($data['is_limited'])) {
            foreach ((array) ($data['limit_type'] ?? []) as $key => $type) {
                if (!$type) {
                    continue;
                }
                $class = match ($type) {
                    'Item'     => Item::class,
                    'Currency' => Currency::class,
                    'Recipe'   => Recipe::class,
                    default    => null,
                };
                $model = $class ? $class::find($data['limit_id'][$key] ?? null) : null;
                if (!$model) {
                    throw new \Exception('Choose what each requirement is.');
                }
                if ($type == 'Recipe' && $model->id == $recipe->id) {
                    throw new \Exception('A recipe can\'t require itself.');
                }
                $limits[] = ['limit_type' => $type, 'limit_id' => $model->id, 'quantity' => max(1, (int) ($data['limit_quantity'][$key] ?? 1))];
            }
        }
        $recipe->limits()->delete();
        foreach ($limits as $limit) {
            $recipe->limits()->create($limit);
        }

        $recipe->update(['output' => json_encode($output), 'is_limited' => count($limits) ? 1 : 0]);
    }
}
