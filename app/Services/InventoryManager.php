<?php

namespace App\Services;

use App\Facades\Notifications;
use App\Models\Item\Item;
use App\Models\Mustang\MustangItem;
use App\Models\User\User;
use App\Models\User\UserItem;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class InventoryManager extends Service {
    /*
    |--------------------------------------------------------------------------
    | Inventory Manager
    |--------------------------------------------------------------------------
    |
    | Handles modification of user-owned items.
    |
    */

    /**
     * Grants an item to multiple users.
     *
     * @param array $data
     * @param User  $staff
     *
     * @return bool
     */
    public function grantItems($data, $staff) {
        DB::beginTransaction();

        try {
            foreach ($data['quantities'] as $q) {
                if ($q <= 0) {
                    throw new \Exception('All quantities must be at least 1.');
                }
            }

            // Process names
            $users = User::find($data['names']);
            if (count($users) != count($data['names'])) {
                throw new \Exception('An invalid user was selected.');
            }

            $keyed_quantities = [];
            array_walk($data['item_ids'], function ($id, $key) use (&$keyed_quantities, $data) {
                if ($id != null && !in_array($id, array_keys($keyed_quantities), true)) {
                    $keyed_quantities[$id] = $data['quantities'][$key];
                }
            });

            // Process item
            $items = Item::find($data['item_ids']);
            if (!count($items)) {
                throw new \Exception('No valid items found.');
            }

            foreach ($users as $user) {
                foreach ($items as $item) {
                    if (!$this->logAdminAction($staff, 'Item Grant', 'Granted '.$keyed_quantities[$item->id].' '.$item->displayName.' to '.$user->displayname)) {
                        throw new \Exception('Failed to log admin action.');
                    }
                    if ($this->creditItem($staff, $user, 'Staff Grant', Arr::only($data, ['data', 'disallow_transfer', 'notes']), $item, $keyed_quantities[$item->id])) {
                        Notifications::create('ITEM_GRANT', $user, [
                            'item_name'     => $item->name,
                            'item_quantity' => $keyed_quantities[$item->id],
                            'sender_url'    => $staff->url,
                            'sender_name'   => $staff->name,
                        ]);
                    } else {
                        throw new \Exception('Failed to credit items to '.$user->name.'.');
                    }
                }
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Grants an item to a mustang.
     *
     * @param array                       $data
     * @param \App\Models\Mustang\Mustang $mustang
     * @param User                        $staff
     *
     * @return bool
     */
    public function grantMustangItems($data, $mustang, $staff) {
        DB::beginTransaction();

        try {
            if (!$mustang) {
                throw new \Exception('Invalid mustang selected.');
            }

            foreach ($data['quantities'] as $q) {
                if ($q <= 0) {
                    throw new \Exception('All quantities must be at least 1.');
                }
            }

            $keyed_quantities = [];
            array_walk($data['item_ids'], function ($id, $key) use (&$keyed_quantities, $data) {
                if ($id != null && !in_array($id, array_keys($keyed_quantities), true)) {
                    $keyed_quantities[$id] = $data['quantities'][$key];
                }
            });

            // Process item(s)
            $items = Item::find($data['item_ids']);
            foreach ($items as $i) {
                if (!$i->category->is_mustang_owned) {
                    throw new \Exception('One of these items cannot be owned by mustangs.');
                }
            }
            if (!count($items)) {
                throw new \Exception('No valid items found.');
            }

            foreach ($items as $item) {
                if (!$this->logAdminAction($staff, 'Item Grant', 'Granted '.$keyed_quantities[$item->id].' '.$item->displayName.' to '.$mustang->displayname)) {
                    throw new \Exception('Failed to log admin action.');
                }
                $this->creditItem($staff, $mustang, 'Staff Grant', Arr::only($data, ['data', 'disallow_transfer', 'notes']), $item, $keyed_quantities[$item->id]);
                if ($mustang->is_visible && $mustang->user_id) {
                    Notifications::create('MUSTANG_ITEM_GRANT', $mustang->user, [
                        'item_name'      => $item->name,
                        'item_quantity'  => $keyed_quantities[$item->id],
                        'sender_url'     => $staff->url,
                        'sender_name'    => $staff->name,
                        'mustang_name'   => $mustang->fullName,
                        'mustang_slug'   => $mustang->slug,
                    ]);
                }
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Transfers items between a user and mustang.
     *
     * @param \App\Models\Mustang\Mustang|User $sender
     * @param \App\Models\Mustang\Mustang|User $recipient
     * @param MustangItem|UserItem             $stacks
     * @param int                              $quantities
     * @param mixed                            $user
     *
     * @return bool
     */
    public function transferMustangStack($sender, $recipient, $stacks, $quantities, $user) {
        DB::beginTransaction();

        try {
            foreach ($stacks as $key=> $stack) {
                $quantity = $quantities[$key];

                if (!$stack) {
                    throw new \Exception('Invalid or no stack selected.');
                }
                if (!$recipient) {
                    throw new \Exception('Invalid recipient selected.');
                }
                if (!$sender) {
                    throw new \Exception('Invalid sender selected.');
                }

                if ($recipient->logType == 'Mustang' && $sender->logType == 'Mustang') {
                    throw new \Exception('Cannot transfer items between mustangs.');
                }
                if ($recipient->logType == 'Mustang' && !$sender->hasPower('edit_inventories') && !$recipient->is_visible) {
                    throw new \Exception('Invalid mustang selected.');
                }
                if (!$stacks) {
                    throw new \Exception('Invalid stack selected.');
                }
                if ($sender->logType == 'Mustang' && $quantity <= 0 && $stack->count > 0) {
                    $quantity = $stack->count;
                }
                if ($quantity <= 0) {
                    throw new \Exception('Invalid quantity entered.');
                }

                if (($recipient->logType == 'Mustang' && !$sender->hasPower('edit_inventories') && !$user == $recipient->user) || ($recipient->logType == 'User' && !$user->hasPower('edit_inventories') && !$user == $sender->user)) {
                    throw new \Exception("Cannot transfer items to/from a mustang you don't own.");
                }

                if ($recipient->logType == 'Mustang' && !$stack->item->category->is_mustang_owned) {
                    throw new \Exception('One of the selected items cannot be owned by mustangs.');
                }
                if ((!$stack->item->allow_transfer || isset($stack->data['disallow_transfer'])) && !$user->hasPower('edit_inventories')) {
                    throw new \Exception('One of the selected items cannot be transferred.');
                }
                if ($stack->availableQuantity < $quantity) {
                    throw new \Exception('Quantity to transfer exceeds how many are available.');
                }

                // Check that hold count isn't being exceeded
                if ($stack->item->category->mustang_limit > 0) {
                    $limit = $stack->item->category->mustang_limit;
                }
                if ($recipient->logType == 'Mustang' && isset($limit)) {
                    $limitedItems = Item::where('item_category_id', $stack->item->category->id);
                    $ownedLimitedItems = MustangItem::with('item')->whereIn('item_id', $limitedItems->pluck('id'))->whereNull('deleted_at')->where('count', '>', '0')->where('mustang_id', $recipient->id)->get();
                    $newOwnedLimit = $ownedLimitedItems->pluck('count')->sum() + $quantity;
                }

                if ($recipient->logType == 'Mustang' && isset($limit) && ($ownedLimitedItems->pluck('count')->sum() >= $limit || $newOwnedLimit > $limit)) {
                    throw new \Exception('One of the selected items exceeds the limit mustangs can own for its category.');
                }

                $this->creditItem($sender, $recipient, $sender->logType == 'User' ? 'User → Mustang Transfer' : 'Mustang → User Transfer', $stack->data, $stack->item, $quantity);

                $stack->count -= $quantity;
                $stack->save();
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Transfers items between user stacks.
     *
     * @param User     $sender
     * @param User     $recipient
     * @param UserItem $stacks
     * @param int      $quantities
     *
     * @return bool
     */
    public function transferStack($sender, $recipient, $stacks, $quantities) {
        DB::beginTransaction();

        try {
            foreach ($stacks as $key=> $stack) {
                $quantity = $quantities[$key];
                if (!$sender->hasAlias) {
                    throw new \Exception('You need to have a linked social media account before you can perform this action.');
                }
                if (!$stack) {
                    throw new \Exception('An invalid item was selected.');
                }
                if ($stack->user_id != $sender->id && !$sender->hasPower('edit_inventories')) {
                    throw new \Exception('You do not own one of the selected items.');
                }
                if ($stack->user_id == $recipient->id) {
                    throw new \Exception("Cannot send items to the item's owner.");
                }
                if (!$recipient) {
                    throw new \Exception('Invalid recipient selected.');
                }
                if (!$recipient->hasAlias) {
                    throw new \Exception('Cannot transfer items to a non-verified member.');
                }
                if ($recipient->is_banned) {
                    throw new \Exception('Cannot transfer items to a banned member.');
                }
                if ((!$stack->item->allow_transfer || isset($stack->data['disallow_transfer'])) && !$sender->hasPower('edit_inventories')) {
                    throw new \Exception('One of the selected items cannot be transferred.');
                }
                if ($stack->availableQuantity < $quantity) {
                    throw new \Exception('Quantity to transfer exceeds how many are available.');
                }

                $oldUser = $stack->user;
                if ($this->moveStack($stack->user, $recipient, ($stack->user_id == $sender->id ? 'User Transfer' : 'Staff Transfer'), ['data' => ($stack->user_id != $sender->id ? 'Transferred by '.$sender->displayName : '')], $stack, $quantity)) {
                    Notifications::create('ITEM_TRANSFER', $recipient, [
                        'item_name'     => $stack->item->name,
                        'item_quantity' => $quantity,
                        'sender_url'    => $sender->url,
                        'sender_name'   => $sender->name,
                    ]);
                    if ($stack->user_id != $sender->id) {
                        Notifications::create('FORCED_ITEM_TRANSFER', $oldUser, [
                            'item_name'     => $stack->item->name,
                            'item_quantity' => $quantity,
                            'sender_url'    => $sender->url,
                            'sender_name'   => $sender->name,
                        ]);
                    }
                }
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes items from stack.
     *
     * @param \App\Models\Mustang\Mustang|User $owner
     * @param MustangItem|UserItem             $stacks
     * @param int                              $quantities
     * @param mixed                            $user
     *
     * @return bool
     */
    public function deleteStack($owner, $stacks, $quantities, $user) {
        DB::beginTransaction();

        try {
            if ($owner->logType == 'User') {
                foreach ($stacks as $key=> $stack) {
                    $quantity = $quantities[$key];
                    if (!$owner->hasAlias) {
                        throw new \Exception('You need to have a linked social media account before you can perform this action.');
                    }
                    if (!$stack) {
                        throw new \Exception('An invalid item was selected.');
                    }
                    if ($stack->user_id != $owner->id && !$user->hasPower('edit_inventories')) {
                        throw new \Exception('You do not own one of the selected items.');
                    }
                    if ($stack->availableQuantity < $quantity) {
                        throw new \Exception('Quantity to delete exceeds how many are available.');
                    }

                    $oldUser = $stack->user;

                    if ($this->debitStack($stack->user, ($stack->user_id == $user->id ? 'User Deleted' : 'Staff Deleted'), ['data' => ($stack->user_id != $user->id ? 'Deleted by '.$user->displayName : '')], $stack, $quantity)) {
                        if ($stack->user_id != $user->id) {
                            Notifications::create('ITEM_REMOVAL', $oldUser, [
                                'item_name'     => $stack->item->name,
                                'item_quantity' => $quantity,
                                'sender_url'    => $user->url,
                                'sender_name'   => $user->name,
                            ]);
                        }
                    }
                }
            } else {
                foreach ($stacks as $key=> $stack) {
                    $quantity = $quantities[$key];
                    if (!$user->hasAlias) {
                        throw new \Exception('You need to have a linked social media account before you can perform this action.');
                    }
                    if (!$stack) {
                        throw new \Exception('An invalid item was selected.');
                    }
                    if ($stack->mustang->user_id != $user->id && !$user->hasPower('edit_inventories')) {
                        throw new \Exception('You do not own one of the selected items.');
                    }
                    if ($stack->availableQuantity < $quantity) {
                        throw new \Exception('Quantity to delete exceeds how many are available.');
                    }

                    if ($this->debitStack($stack->mustang, ($stack->mustang->user_id == $user->id ? 'User Deleted' : 'Staff Deleted'), ['data' => ($stack->mustang->user_id != $user->id ? 'Deleted by '.$user->displayName : '')], $stack, $quantity)) {
                        if ($stack->mustang->user_id != $user->id && $stack->mustang->is_visible && $stack->mustang->user_id) {
                            Notifications::create('MUSTANG_ITEM_REMOVAL', $stack->mustang->user, [
                                'item_name'      => $stack->item->name,
                                'item_quantity'  => $quantity,
                                'sender_url'     => $user->url,
                                'sender_name'    => $user->name,
                                'mustang_name'   => $stack->mustang->fullName,
                                'mustang_slug'   => $stack->mustang->slug,
                            ]);
                        }
                    }
                }
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Sells items from stack.
     *
     * @param User     $user
     * @param UserItem $stacks
     * @param int      $quantities
     *
     * @return bool
     */
    public function resellStack($user, $stacks, $quantities) {
        DB::beginTransaction();

        try {
            foreach ($stacks as $key=> $stack) {
                $quantity = $quantities[$key];
                if (!$user->hasAlias) {
                    throw new \Exception('You need to have a linked social media account before you can perform this action.');
                }
                if (!$stack) {
                    throw new \Exception('An invalid item was selected.');
                }
                if ($stack->user_id != $user->id && !$user->hasPower('edit_inventories')) {
                    throw new \Exception('You do not own one of the selected items.');
                }
                if ($stack->availableQuantity < $quantity) {
                    throw new \Exception('Quantity to sell exceeds how many are available.');
                }
                if (!isset($stack->item->data['resell'])) {
                    throw new \Exception('This item cannot be sold.');
                }
                if (!config('lorekeeper.extensions.item_entry_expansion.resale_function')) {
                    throw new \Exception('This function is not currently enabled.');
                }

                $oldUser = $stack->user;

                $currencyManager = new CurrencyManager;
                if (isset($stack->item->data['resell']) && $stack->item->data['resell']) {
                    $currency = $stack->item->resell->flip()->pop();
                    $currencyQuantity = $stack->item->resell->pop() * $quantity;

                    if (!$currencyManager->creditCurrency(null, $oldUser, 'Sold Item', 'Sold '.$stack->item->displayName.' ×'.$quantity, $currency, $currencyQuantity)) {
                        throw new \Exception('Failed to credit currency.');
                    }
                }

                if ($this->debitStack($stack->user, ($stack->user_id == $user->id ? 'Sold by User' : 'Sold by Staff'), ['data' => ($stack->user_id != $user->id ? 'Sold by '.$user->displayName : '')], $stack, $quantity)) {
                    if ($stack->user_id != $user->id) {
                        Notifications::create('ITEM_REMOVAL', $oldUser, [
                            'item_name'     => $stack->item->name,
                            'item_quantity' => $quantity,
                            'sender_url'    => $user->url,
                            'sender_name'   => $user->name,
                        ]);
                    }
                }
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Credits an item to a user or mustang.
     *
     * @param \App\Models\Mustang\Mustang|User $sender
     * @param \App\Models\Mustang\Mustang|User $recipient
     * @param string                           $type
     * @param array                            $data
     * @param Item                             $item
     * @param int                              $quantity
     *
     * @return bool
     */
    public function creditItem($sender, $recipient, $type, $data, $item, $quantity) {
        DB::beginTransaction();

        try {
            $encoded_data = \json_encode($data);

            if ($recipient->logType == 'User') {
                $recipient_stack = UserItem::where([
                    ['user_id', '=', $recipient->id],
                    ['item_id', '=', $item->id],
                    ['data', '=', $encoded_data],
                ])->first();

                if (!$recipient_stack) {
                    $recipient_stack = UserItem::create(['user_id' => $recipient->id, 'item_id' => $item->id, 'data' => $encoded_data]);
                }
                $recipient_stack->count += $quantity;
                $recipient_stack->save();
            } else {
                $recipient_stack = MustangItem::where([
                    ['mustang_id', '=', $recipient->id],
                    ['item_id', '=', $item->id],
                    ['data', '=', $encoded_data],
                ])->first();

                if (!$recipient_stack) {
                    $recipient_stack = MustangItem::create(['mustang_id' => $recipient->id, 'item_id' => $item->id, 'data' => $encoded_data]);
                }
                $recipient_stack->count += $quantity;
                $recipient_stack->save();
            }

            if (!$item->is_released) {
                $item->update([
                    'is_released' => 1,
                ]);
            }

            if ($type && !$this->createLog($sender ? $sender->id : null, $sender ? $sender->logType : null, $recipient ? $recipient->id : null, $recipient ? $recipient->logType : null, null, $type, $data['data'], $item->id, $quantity)) {
                throw new \Exception('Failed to create log.');
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Moves items from one user or mustang stack to another.
     *
     * @param \App\Models\Mustang\Mustang|User $sender
     * @param \App\Models\Mustang\Mustang|User $recipient
     * @param string                           $type
     * @param array                            $data
     * @param mixed                            $stack
     * @param mixed                            $quantity
     *
     * @return bool
     */
    public function moveStack($sender, $recipient, $type, $data, $stack, $quantity) {
        DB::beginTransaction();

        try {
            $recipient_stack = UserItem::where([
                ['user_id', '=', $recipient->id],
                ['item_id', '=', $stack->item_id],
                ['data', '=', json_encode($stack->data)],
            ])->first();

            if (!$recipient_stack) {
                $recipient_stack = UserItem::create(['user_id' => $recipient->id, 'item_id' => $stack->item_id, 'data' => json_encode($stack->data)]);
            }

            $stack->count -= $quantity;
            $recipient_stack->count += $quantity;
            $stack->save();
            $recipient_stack->save();

            if ($type && !$this->createLog($sender ? $sender->id : null, $sender ? $sender->logType : null, $recipient->id, $recipient ? $recipient->logType : null, $stack->id, $type, $data['data'], $stack->item_id, $quantity)) {
                throw new \Exception('Failed to create log.');
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Debits an item from a user or mustang.
     *
     * @param \App\Models\Mustang\Mustang|User $owner
     * @param string                           $type
     * @param array                            $data
     * @param \App\Models\Item\UserItem        $stack
     * @param mixed                            $quantity
     *
     * @return bool
     */
    public function debitStack($owner, $type, $data, $stack, $quantity) {
        DB::beginTransaction();

        try {
            $stack->count -= $quantity;
            $stack->save();

            if ($type && !$this->createLog($owner ? $owner->id : null, $owner ? $owner->logType : null, null, null, $stack->id, $type, $data['data'], $stack->item->id, $quantity)) {
                throw new \Exception('Failed to create log.');
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Names an item stack.
     *
     * @param \App\Models\Mustang\Mustang|User $owner
     * @param MustangItem|UserItem             $stacks
     * @param mixed                            $name
     * @param mixed                            $user
     *
     * @return bool
     */
    public function nameStack($owner, $stacks, $name, $user) {
        DB::beginTransaction();

        try {
            foreach ($stacks as $key=> $stack) {
                if (!$user->hasAlias) {
                    throw new \Exception('You need to have a linked social media account before you can perform this action.');
                }
                if (!$stack) {
                    throw new \Exception('An invalid item was selected.');
                }
                if ($stack->mustang->user_id != $user->id && !$user->hasPower('edit_inventories')) {
                    throw new \Exception('You do not own one of the selected items.');
                }

                $stack['stack_name'] = $name;
                $stack->save();
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Creates an inventory log.
     *
     * @param int    $senderId
     * @param string $senderType
     * @param int    $recipientId
     * @param string $recipientType
     * @param int    $stackId
     * @param string $type
     * @param string $data
     * @param int    $quantity
     * @param mixed  $itemId
     *
     * @return int
     */
    public function createLog($senderId, $senderType, $recipientId, $recipientType, $stackId, $type, $data, $itemId, $quantity) {
        return DB::table('items_log')->insert(
            [
                'sender_id'      => $senderId,
                'sender_type'    => $senderType,
                'recipient_id'   => $recipientId,
                'recipient_type' => $recipientType,
                'stack_id'       => $stackId,
                'log'            => $type.($data ? ' ('.$data.')' : ''),
                'log_type'       => $type,
                'data'           => $data, // this should be just a string
                'item_id'        => $itemId,
                'quantity'       => $quantity,
                'created_at'     => Carbon::now(),
                'updated_at'     => Carbon::now(),
            ]
        );
    }

    /**
     * Consolidates a user's item stacks.
     *
     * @param User $user
     *
     * @return bool
     */
    public function consolidateInventory($user) {
        DB::beginTransaction();

        try {
            if (!$user->hasAlias) {
                throw new \Exception('You need to have a linked social media account before you can perform this action.');
            }

            // Making a very large assumption here that there aren't going to be a huge number
            // of items to process, due to the nature of ARPGs.

            // Group owned items by ID.
            // We'll exclude stacks that are partially contained in trades, updates and submissions, or being worn.
            $items = UserItem::where('user_id', $user->id)->whereNull('deleted_at')->where('equipped_count', 0)
                ->where(function ($query) {
                    $query->where('trade_count', 0)->orWhereNull('trade_count');
                })->where(function ($query) {
                    $query->where('update_count', 0)->orWhereNull('update_count');
                })->where(function ($query) {
                    $query->where('submission_count', 0)->orWhereNull('submission_count');
                })->get()->groupBy('item_id');

            foreach ($items as $itemId => $itemVariations) {
                $variations = [];

                // We'll loop over the user items to obtain the first of each variant of item, to update with the final count.
                // Variations are distinguished by having the same data field.
                foreach ($itemVariations as $typeVariation) {
                    $isNew = true;
                    foreach ($variations as $foundVariation) {
                        // Found an existing match.
                        // The count can be added to the existing variation, and this row can be deleted.
                        // Just for the sake of reducing confusion when looking in the DB,
                        // We'll also reduce its count to 0 before deletion.
                        if ($foundVariation->data == $typeVariation->data) {
                            $isNew = false;
                            $foundVariation->count += $typeVariation->count;
                            $typeVariation->count = 0;
                            $typeVariation->save();
                            $typeVariation->delete();
                            break;
                        }
                    }
                    // No match, add a new variation
                    if ($isNew) {
                        $variations[] = $typeVariation;
                    }
                }

                // At the end, save the rows in the variations array
                foreach ($variations as $variation) {
                    $variation->save();
                }
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }
}
