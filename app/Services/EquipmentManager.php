<?php

namespace App\Services;

use App\Models\Character\Character;
use App\Models\Equipment;
use App\Models\User\User;
use App\Models\User\UserItem;
use Illuminate\Support\Facades\DB;

class EquipmentManager extends Service {
    /*
    |--------------------------------------------------------------------------
    | Equipment Manager
    |--------------------------------------------------------------------------
    |
    | Handles tack and apparel worn by mustangs and characters.
    | Equipped items stay in their owner's inventory, but are held there like items in a trade.
    |
    */

    /**
     * Equips one of an item, from whichever of the user's stacks has a spare.
     *
     * @param \App\Models\Mustang\Mustang|Character|null $wearer
     * @param int                                        $itemId
     * @param User                                       $user
     *
     * @return bool
     */
    public function equipItem($wearer, $itemId, $user) {
        $stack = UserItem::where('user_id', $user->id)->where('item_id', $itemId)->where('count', '>', 0)->get()->firstWhere('availableQuantity', '>', 0);

        return $this->equip($wearer, $stack ? [$stack->id => 1] : [], $user);
    }

    /**
     * Equips items from particular stacks.
     *
     * @param \App\Models\Mustang\Mustang|Character|null $wearer
     * @param array                                      $quantities by stack ID
     * @param User                                       $user
     *
     * @return bool
     */
    public function equip($wearer, $quantities, $user) {
        DB::beginTransaction();

        try {
            if (!$wearer) {
                throw new \Exception('Please choose who will wear this.');
            }
            if ($wearer->user_id != $user->id) {
                throw new \Exception('You can only equip your own mustangs and characters.');
            }
            if (!$quantities) {
                throw new \Exception('You don\'t have a spare one of those to equip.');
            }

            if ($wearer instanceof Character) {
                // Locked so that the slots hold if two items are equipped at once
                $wearer = Character::where('id', $wearer->id)->lockForUpdate()->first();
                $free = $wearer ? max($wearer->slots - $wearer->equipment()->count(), 0) : 0;
                if (array_sum(array_map('intval', $quantities)) > $free) {
                    throw new \Exception(e($wearer?->name).' has '.($free ?: 'no').' free apparel slot'.($free == 1 ? '' : 's').'. Remove something first, or buy another slot on their page.');
                }
            }

            $sort = $wearer->equipment()->max('sort') ?? 0;
            foreach ($quantities as $stackId => $quantity) {
                // Locked so that the same item can't be equipped twice at once
                $stack = UserItem::where('id', $stackId)->lockForUpdate()->first();
                if (!$stack || $stack->user_id != $user->id) {
                    throw new \Exception('This item does not belong to you.');
                }
                $item = $stack->item;
                if (!$item->sizes) {
                    throw new \Exception($item->name.' can\'t be equipped.');
                }
                if (!in_array($wearer::wearerType(), $item->sizes)) {
                    throw new \Exception($item->name.' is the wrong size. It only fits '.$item->sizeNames.'.');
                }
                $quantity = (int) $quantity;
                if ($quantity < 1 || $quantity > $stack->availableQuantity) {
                    throw new \Exception('You don\'t have that many spare '.$item->name.' to equip.');
                }

                for ($i = 0; $i < $quantity; $i++) {
                    $wearer->equipment()->create(['wearer_type' => $wearer::wearerType(), 'user_item_id' => $stack->id, 'sort' => ++$sort]);
                }
                $stack->equipped_count += $quantity;
                $stack->save();
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Puts one of a background item behind a mustang or character, from whichever of the user's stacks has a spare.
     *
     * @param \App\Models\Mustang\Mustang|Character|null $wearer
     * @param int                                        $itemId
     * @param User                                       $user
     *
     * @return bool
     */
    public function applyBackgroundItem($wearer, $itemId, $user) {
        $stack = UserItem::where('user_id', $user->id)->where('item_id', $itemId)->where('count', '>', 0)->get()->firstWhere('availableQuantity', '>', 0);

        return $this->applyBackground($wearer, $stack?->id, $user);
    }

    /**
     * Puts a background behind a mustang or character. Any background already there goes back to the inventory.
     *
     * @param \App\Models\Mustang\Mustang|Character|null $wearer
     * @param int|null                                   $stackId
     * @param User                                       $user
     *
     * @return bool
     */
    public function applyBackground($wearer, $stackId, $user) {
        DB::beginTransaction();

        try {
            if (!$wearer) {
                throw new \Exception('Please choose who this goes behind.');
            }
            // Locked so that two backgrounds can't be applied at once
            $wearer = $wearer::where('id', $wearer->id)->lockForUpdate()->first();
            if (!$wearer || $wearer->user_id != $user->id) {
                throw new \Exception('You can only change the background of your own mustangs and characters.');
            }

            foreach ($wearer->background()->get() as $old) {
                $this->remove($old);
            }

            $stack = UserItem::where('id', $stackId)->lockForUpdate()->first();
            if (!$stack || $stack->user_id != $user->id || $stack->availableQuantity < 1) {
                throw new \Exception('You don\'t have a spare one of those to use.');
            }
            $item = $stack->item;
            $type = $wearer::wearerType();
            if (!$item->backgroundFits) {
                throw new \Exception($item->name.' isn\'t a background.');
            }
            if (!in_array($type, $item->backgroundFits)) {
                throw new \Exception($item->name.' is only for '.implode(' and ', array_map(fn ($fit) => config('lorekeeper.equipment.wearers.'.$fit.'.name'), $item->backgroundFits)).'.');
            }

            Equipment::create(['wearer_type' => $type, 'wearer_id' => $wearer->id, 'user_item_id' => $stack->id, 'is_background' => 1]);
            $stack->equipped_count++;
            $stack->save();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Buys a character's next apparel slot.
     *
     * @param Character|null $character
     * @param int            $price     the price the user was shown
     * @param User           $user
     *
     * @return bool
     */
    public function buySlot($character, $price, $user) {
        DB::beginTransaction();

        try {
            if (!$character || $character->user_id != $user->id) {
                throw new \Exception('You can only buy slots for your own characters.');
            }
            // Locked so that nothing can be paid for twice, or with money that was just spent on another character
            User::where('id', $user->id)->lockForUpdate()->first();
            $character = Character::where('id', $character->id)->lockForUpdate()->firstOrFail();
            if ($character->nextSlotPrice === null) {
                throw new \Exception(e($character->name).' already has as many apparel slots as allowed.');
            }
            if ($character->nextSlotPrice != $price) {
                throw new \Exception('The price has changed since you opened the page. Please check it and try again.');
            }
            $currency = Character::slotCurrency();
            if (!$currency) {
                throw new \Exception('Slots can\'t be bought at the moment.');
            }

            $character->update(['bought_slots' => $character->bought_slots + 1]);
            $currencyManager = new CurrencyManager;
            if ($price > 0 && !$currencyManager->debitCurrency($user, null, 'Apparel Slot', 'Slot '.$character->slots.' for '.$character->displayName, $currency, $price)) {
                throw new \Exception('You don\'t have enough '.$currency->name.'.');
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Removes a piece of equipment.
     *
     * @param Equipment $equipment
     * @param User      $user
     *
     * @return bool
     */
    public function unequip($equipment, $user) {
        DB::beginTransaction();

        try {
            if (!$this->canManage($equipment->wearer, $user)) {
                throw new \Exception('You can only change equipment on your own mustangs and characters.');
            }
            $this->remove($equipment);

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Changes the order equipment is shown in.
     *
     * @param \App\Models\Mustang\Mustang|Character|null $wearer
     * @param string                                     $order  comma-separated equipment IDs
     * @param User                                       $user
     *
     * @return bool
     */
    public function sort($wearer, $order, $user) {
        DB::beginTransaction();

        try {
            if (!$this->canManage($wearer, $user)) {
                throw new \Exception('You can only change equipment on your own mustangs and characters.');
            }

            $ids = array_map('intval', explode(',', (string) $order));
            $worn = $wearer->equipment()->pluck('id')->all();
            if (count($ids) != count($worn) || array_diff($worn, $ids)) {
                throw new \Exception('The equipment has changed since you opened the page. Please try again.');
            }
            foreach ($ids as $sort => $id) {
                Equipment::where('id', $id)->update(['sort' => $sort + 1]);
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Returns everything a mustang or character is wearing, and its background, to its owner's inventory.
     * Errors aren't caught here, so that they stop whatever is moving or deleting the wearer.
     *
     * @param \App\Models\Mustang\Mustang|Character $wearer
     */
    public function release($wearer) {
        DB::transaction(function () use ($wearer) {
            foreach ($wearer->equipment()->get()->concat($wearer->background()->get()) as $equipment) {
                $this->remove($equipment);
            }
        });
    }

    /**
     * Deletes a piece of equipment and frees up the item. Must be called in a transaction.
     *
     * @param Equipment $equipment
     */
    private function remove($equipment) {
        $stack = UserItem::withTrashed()->where('id', $equipment->user_item_id)->lockForUpdate()->first();
        // Nothing is deleted if it was already removed, such as by a second click
        if (Equipment::where('id', $equipment->id)->delete() && $stack && $stack->equipped_count > 0) {
            $stack->equipped_count--;
            $stack->save();
        }
    }

    /**
     * Checks whether a user may remove or reorder a wearer's equipment.
     *
     * @param \App\Models\Mustang\Mustang|Character|null $wearer
     * @param User                                       $user
     *
     * @return bool
     */
    private function canManage($wearer, $user) {
        return $wearer && ($wearer->user_id == $user->id || $user->hasPower('manage_mustangs'));
    }
}
