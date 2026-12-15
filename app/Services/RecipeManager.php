<?php

namespace App\Services;

use App\Models\Currency\Currency;
use App\Models\Item\Item;
use App\Models\User\User;
use App\Models\User\UserCurrency;
use App\Models\User\UserItem;
use App\Models\User\UserRecipe;
use Illuminate\Support\Facades\DB;

class RecipeManager extends Service {
    /*
    |--------------------------------------------------------------------------
    | Recipe Manager
    |--------------------------------------------------------------------------
    |
    | Handles crafting recipes (Crafting System extension).
    |
    */

    /**
     * The most times a recipe can be crafted at once.
     *
     * @var int
     */
    public const MAX_TIMES = 50;

    /**
     * Crafts a recipe one or more times.
     *
     * @param \App\Models\Recipe\Recipe $recipe
     * @param \App\Models\User\User     $user
     * @param int                       $times
     * @param array|null                $use   for flexible ingredients, [ingredient id => [item id => quantity]]
     *
     * @return array|bool the rewards given
     */
    public function craftRecipe($recipe, $user, $times = 1, $use = null) {
        DB::beginTransaction();

        try {
            // One craft at a time per user, so two at once can't spend the same items
            $user = User::where('id', $user->id)->lockForUpdate()->first();

            $times = (int) $times;
            if ($times < 1 || $times > self::MAX_TIMES) {
                throw new \Exception('You can craft between 1 and '.self::MAX_TIMES.' at a time.');
            }
            if (!$recipe->is_visible && !$user->hasPower('edit_data')) {
                throw new \Exception('This recipe isn\'t available.');
            }
            if ($recipe->needs_unlocking && !UserRecipe::where('user_id', $user->id)->where('recipe_id', $recipe->id)->exists()) {
                throw new \Exception('You haven\'t unlocked this recipe yet.');
            }
            if ($missing = $this->missingRequirements($recipe, $user)) {
                throw new \Exception('You need to '.lcfirst(strip_tags($missing[0])).' to craft this.');
            }

            // Work out which items to spend, then check the user has them free
            $plan = $this->planItems($recipe, $user, $times, $use);
            $stacks = UserItem::where('user_id', $user->id)->whereIn('item_id', array_keys($plan))->where('count', '>', 0)->lockForUpdate()->get();
            foreach ($plan as $itemId => $needed) {
                $free = $stacks->where('item_id', $itemId)->sum(fn ($stack) => max(0, $stack->availableQuantity));
                if ($free < $needed) {
                    $name = Item::find($itemId)->name ?? 'an item';
                    throw new \Exception('You need '.$needed.' × '.$name.' but only have '.$free.' free (not held in trades, submissions or design updates, or in use).');
                }
            }

            // And the currency
            $currencies = [];
            foreach ($recipe->ingredients->where('ingredient_type', 'Currency') as $ingredient) {
                $id = $ingredient->data[0] ?? null;
                $currencies[$id] = ($currencies[$id] ?? 0) + $ingredient->quantity * $times;
            }
            foreach ($currencies as $id => $needed) {
                $currency = Currency::find($id);
                $have = (int) UserCurrency::where('user_id', $user->id)->where('currency_id', $id)->value('quantity');
                if (!$currency || $have < $needed) {
                    throw new \Exception('You need '.($currency ? $currency->display($needed) : 'a currency that no longer exists').' to craft this.');
                }
            }

            // Spend the ingredients
            $note = 'Used to craft '.$recipe->name.($times > 1 ? ' ×'.$times : '');
            $inventory = new InventoryManager;
            foreach ($plan as $itemId => $needed) {
                foreach ($stacks->where('item_id', $itemId) as $stack) {
                    $take = min(max(0, $stack->availableQuantity), $needed);
                    if ($take && !$inventory->debitStack($user, 'Crafting', ['data' => $note], $stack, $take)) {
                        throw new \Exception('Failed to take the ingredients.');
                    }
                    $needed -= $take;
                    if (!$needed) {
                        break;
                    }
                }
            }
            $wallet = new CurrencyManager;
            foreach ($currencies as $id => $needed) {
                if (!$wallet->debitCurrency($user, null, 'Crafting', $note, Currency::find($id), $needed)) {
                    throw new \Exception('Failed to take the currency.');
                }
            }

            // Hand out the rewards; loot tables are rolled once per craft
            $given = createAssetsArray();
            for ($i = 0; $i < $times; $i++) {
                $rewards = fillUserAssets($recipe->rewardItems, null, $user, 'Crafting Reward', [
                    'data' => 'Crafted with the '.$recipe->displayName.' recipe',
                ]);
                if (!$rewards) {
                    throw new \Exception('Failed to give the rewards.');
                }
                // (fillUserAssets drops the rolled loot_tables key, so merge what's there)
                foreach ($rewards as $assets) {
                    foreach ((array) $assets as $asset) {
                        addAsset($given, $asset['asset'], $asset['quantity']);
                    }
                }
            }

            return $this->commitReturn($given);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Lists the requirements the user doesn't meet.
     *
     * @param \App\Models\Recipe\Recipe $recipe
     * @param \App\Models\User\User     $user
     *
     * @return array descriptions of what's missing
     */
    public function missingRequirements($recipe, $user) {
        $missing = [];
        if (!$recipe->is_limited) {
            return $missing;
        }
        foreach ($recipe->limits as $limit) {
            $met = match ($limit->limit_type) {
                'Item'     => UserItem::where('user_id', $user->id)->where('item_id', $limit->limit_id)->sum('count') >= $limit->quantity,
                'Currency' => (int) UserCurrency::where('user_id', $user->id)->where('currency_id', $limit->limit_id)->value('quantity') >= $limit->quantity,
                'Recipe'   => $limit->reward && $limit->reward->isKnownBy($user),
                default    => false,
            };
            if (!$met) {
                $missing[] = $limit->display;
            }
        }

        return $missing;
    }

    /**
     * Counts the user's free items (not held or in use), by item id.
     *
     * @param \App\Models\User\User $user
     * @param array                 $itemIds
     *
     * @return array
     */
    public function freeItems($user, $itemIds) {
        $free = [];
        foreach (UserItem::where('user_id', $user->id)->whereIn('item_id', $itemIds)->where('count', '>', 0)->get() as $stack) {
            $free[$stack->item_id] = ($free[$stack->item_id] ?? 0) + max(0, $stack->availableQuantity);
        }

        return array_filter($free);
    }

    /**
     * Suggests which items to use for each item ingredient, from what the user has free.
     * Fixed ingredients go first; flexible ones use what's left, most plentiful first.
     *
     * @param \App\Models\Recipe\Recipe $recipe
     * @param \App\Models\User\User     $user
     * @param int                       $times
     *
     * @return array [ingredient id => [item id => quantity]], short where they don't have enough
     */
    public function suggest($recipe, $user, $times = 1) {
        $ingredients = $recipe->ingredients->where('is_item', true)->sortBy(fn ($i) => $i->ingredient_type == 'Item' ? 0 : 1);
        $left = $this->freeItems($user, $ingredients->flatMap(fn ($i) => $i->eligibleItemIds)->unique()->all());
        $choice = [];
        foreach ($ingredients as $ingredient) {
            $needed = $ingredient->quantity * $times;
            $choice[$ingredient->id] = [];
            $options = array_intersect_key($left, array_flip($ingredient->eligibleItemIds));
            arsort($options);
            foreach ($options as $itemId => $count) {
                $take = min($count, $needed);
                if ($take) {
                    $choice[$ingredient->id][$itemId] = $take;
                    $left[$itemId] -= $take;
                    $needed -= $take;
                }
                if (!$needed) {
                    break;
                }
            }
        }

        return $choice;
    }

    /**
     * Turns the user's choices into a total per item, checking each ingredient is fully and validly covered.
     *
     * @param \App\Models\Recipe\Recipe $recipe
     * @param \App\Models\User\User     $user
     * @param int                       $times
     * @param array|null                $use
     *
     * @return array [item id => quantity]
     */
    private function planItems($recipe, $user, $times, $use) {
        $use = is_array($use) ? $use : [];
        $suggested = null;
        $plan = [];
        foreach ($recipe->ingredients->where('is_item', true) as $ingredient) {
            $needed = $ingredient->quantity * $times;
            $eligible = $ingredient->eligibleItemIds;

            if ($ingredient->ingredient_type == 'Item') {
                $chosen = [$eligible[0] ?? 0 => $needed];
            } elseif (isset($use[$ingredient->id]) && is_array($use[$ingredient->id])) {
                $chosen = [];
                foreach ($use[$ingredient->id] as $itemId => $quantity) {
                    $quantity = (int) $quantity;
                    if ($quantity < 0 || ($quantity && !in_array((int) $itemId, $eligible))) {
                        throw new \Exception('One of the chosen items can\'t be used for that ingredient.');
                    }
                    if ($quantity) {
                        $chosen[(int) $itemId] = $quantity;
                    }
                }
            } else {
                $suggested ??= $this->suggest($recipe, $user, $times);
                $chosen = $suggested[$ingredient->id] ?? [];
            }

            if (array_sum($chosen) != $needed) {
                throw new \Exception('Choose exactly '.$needed.' item'.($needed == 1 ? '' : 's').' for '.strip_tags(preg_replace('/^\d+ ×/u', $needed.' ×', $ingredient->display)).'.');
            }
            foreach ($chosen as $itemId => $quantity) {
                $plan[$itemId] = ($plan[$itemId] ?? 0) + $quantity;
            }
        }

        return $plan;
    }
}
