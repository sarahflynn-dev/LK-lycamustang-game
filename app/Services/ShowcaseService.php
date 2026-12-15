<?php

namespace App\Services;

use App\Facades\Settings;
use App\Models\Showcase\Showcase;
use App\Models\Showcase\ShowcaseStock;
use App\Models\User\UserItem;
use Illuminate\Support\Facades\DB;

class ShowcaseService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Showcase Service (Showcases extension by CH3RVB and Newt)
    |--------------------------------------------------------------------------
    |
    | Handles showcases and moving items between them and their owner's inventory.
    |
    */

    /**
     * Creates a showcase.
     *
     * @param array                 $data
     * @param \App\Models\User\User $user
     *
     * @return bool|Showcase
     */
    public function createShowcase($data, $user) {
        DB::beginTransaction();

        try {
            $limit = (int) Settings::get('user_showcase_limit');
            if ($limit > 0 && Showcase::where('user_id', $user->id)->count() >= $limit) {
                throw new \Exception('You already have the most '.__('showcase.showcases').' you can make ('.$limit.').');
            }

            $showcase = Showcase::create([
                'user_id'            => $user->id,
                'name'               => $data['name'],
                'description'        => $data['description'] ?? null,
                'parsed_description' => !empty($data['description']) ? parse($data['description']) : null,
                'is_active'          => isset($data['is_active']),
                'sort'               => (int) Showcase::where('user_id', $user->id)->max('sort') + 1,
            ]);
            $this->saveImage($showcase, $data);

            return $this->commitReturn($showcase);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Updates a showcase.
     *
     * @param Showcase              $showcase
     * @param array                 $data
     * @param \App\Models\User\User $user
     *
     * @return bool|Showcase
     */
    public function updateShowcase($showcase, $data, $user) {
        DB::beginTransaction();

        try {
            if (!$showcase || !$showcase->canEdit($user)) {
                throw new \Exception('You can\'t edit this '.__('showcase.showcase').'.');
            }

            if (!empty($data['remove_image']) && $showcase->has_image) {
                $this->deleteImage($showcase->showcaseImagePath, $showcase->showcaseImageFileName);
                $showcase->has_image = 0;
            }
            $showcase->fill([
                'name'               => $data['name'],
                'description'        => $data['description'] ?? null,
                'parsed_description' => !empty($data['description']) ? parse($data['description']) : null,
                'is_active'          => isset($data['is_active']),
            ])->save();
            $this->saveImage($showcase, $data);

            return $this->commitReturn($showcase);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes a showcase, returning everything in it to its owner's inventory first.
     *
     * @param Showcase              $showcase
     * @param \App\Models\User\User $user
     *
     * @return bool
     */
    public function deleteShowcase($showcase, $user) {
        DB::beginTransaction();

        try {
            if (!$showcase || !$showcase->canEdit($user)) {
                throw new \Exception('You can\'t delete this '.__('showcase.showcase').'.');
            }
            foreach ($showcase->stock()->where('quantity', '>', 0)->get() as $stock) {
                $this->returnStock($showcase, $stock, $stock->quantity);
            }
            $showcase->stock()->delete();
            if ($showcase->has_image) {
                $this->deleteImage($showcase->showcaseImagePath, $showcase->showcaseImageFileName);
            }
            $showcase->delete();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Sorts the user's showcases.
     *
     * @param string                $data comma-separated ids, top first
     * @param \App\Models\User\User $user
     *
     * @return bool
     */
    public function sortShowcases($data, $user) {
        DB::beginTransaction();

        try {
            foreach (array_reverse(explode(',', (string) $data)) as $key => $id) {
                Showcase::where('id', $id)->where('user_id', $user->id)->update(['sort' => $key]);
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Moves items from the user's inventory into their showcase.
     *
     * @param array                 $data     stack_id[] and stack_quantity[stack id]
     * @param \App\Models\User\User $user
     * @param Showcase|null         $showcase
     *
     * @return bool
     */
    public function stockShowcase($data, $user, $showcase) {
        DB::beginTransaction();

        try {
            if (!$showcase || $showcase->user_id != $user->id) {
                throw new \Exception('Choose one of your '.__('showcase.showcases').'.');
            }
            if (empty($data['stack_id'])) {
                throw new \Exception('Choose some items to add.');
            }

            foreach ($data['stack_id'] as $stackId) {
                $stack = UserItem::with('item')->whereKey($stackId)->lockForUpdate()->first();
                if (!$stack || $stack->user_id != $user->id) {
                    throw new \Exception('An item you chose isn\'t in your inventory.');
                }
                $quantity = (int) ($data['stack_quantity'][$stackId] ?? 0);
                if ($quantity < 1) {
                    throw new \Exception('Choose how many of '.$stack->item->name.' to add.');
                }
                if ($quantity > $stack->availableQuantity) {
                    throw new \Exception('You only have '.$stack->availableQuantity.' '.$stack->item->name.' free to add (the rest are held in trades, designs, submissions or worn).');
                }

                $rawData = $stack->getRawOriginal('data');
                $stock = ShowcaseStock::where('showcase_id', $showcase->id)->where('item_id', $stack->item_id)->where('data', $rawData)->lockForUpdate()->first()
                    ?? ShowcaseStock::create(['showcase_id' => $showcase->id, 'item_id' => $stack->item_id, 'data' => $rawData, 'quantity' => 0, 'stock_type' => 'Item', 'is_visible' => 1]);
                $stock->quantity += $quantity;
                $stock->save();

                $stack->count -= $quantity;
                $stack->save();

                $this->log($user->id, 'User', $showcase->id, 'Showcase', 'User → '.ucfirst(__('showcase.showcase')).' Transfer', $stack->data['data'] ?? null, $stack->item_id, $quantity);
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Updates which stock is on display and returns stock to the owner's inventory.
     *
     * @param array                 $data     stock_id[], is_visible[stock id], quantity[stock id]
     * @param Showcase|null         $showcase
     * @param \App\Models\User\User $user
     *
     * @return bool
     */
    public function editStock($data, $showcase, $user) {
        DB::beginTransaction();

        try {
            if (!$showcase || !$showcase->canEdit($user)) {
                throw new \Exception('You can\'t edit this '.__('showcase.showcase').'.');
            }

            foreach ($data['stock_id'] ?? [] as $stockId) {
                $stock = ShowcaseStock::whereKey($stockId)->lockForUpdate()->first();
                if (!$stock || $stock->showcase_id != $showcase->id) {
                    throw new \Exception('An item you chose isn\'t in this '.__('showcase.showcase').'.');
                }
                $stock->is_visible = isset($data['is_visible'][$stockId]);
                $stock->save();

                $quantity = (int) ($data['quantity'][$stockId] ?? 0);
                if ($quantity > 0) {
                    $this->returnStock($showcase, $stock, $quantity);
                }
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Moves stock back to the showcase owner's inventory.
     *
     * @param Showcase      $showcase
     * @param ShowcaseStock $stock
     * @param int           $quantity
     */
    private function returnStock($showcase, $stock, $quantity) {
        if ($quantity > $stock->quantity) {
            throw new \Exception('There are only '.$stock->quantity.' '.$stock->item->name.' in this '.__('showcase.showcase').'.');
        }
        $rawData = $stock->getRawOriginal('data');
        $stack = UserItem::where('user_id', $showcase->user_id)->where('item_id', $stock->item_id)->where('data', $rawData)->lockForUpdate()->first()
            ?? UserItem::create(['user_id' => $showcase->user_id, 'item_id' => $stock->item_id, 'data' => $rawData]);
        $stack->count += $quantity;
        $stack->save();

        $stock->quantity -= $quantity;
        $stock->quantity > 0 ? $stock->save() : $stock->delete();

        $this->log($showcase->id, 'Showcase', $showcase->user_id, 'User', ucfirst(__('showcase.showcase')).' → User Transfer', $stock->data['data'] ?? null, $stock->item_id, $quantity);
    }

    /**
     * Saves an uploaded image.
     *
     * @param Showcase $showcase
     * @param array    $data
     */
    private function saveImage($showcase, $data) {
        if (!empty($data['image'])) {
            $this->handleImage($data['image'], $showcase->showcaseImagePath, $showcase->showcaseImageFileName);
            $showcase->has_image = 1;
            $showcase->save();
        }
    }

    /**
     * Writes an item log.
     *
     * @param mixed $senderId
     * @param mixed $senderType
     * @param mixed $recipientId
     * @param mixed $recipientType
     * @param mixed $type
     * @param mixed $data
     * @param mixed $itemId
     * @param mixed $quantity
     */
    private function log($senderId, $senderType, $recipientId, $recipientType, $type, $data, $itemId, $quantity) {
        if (!(new InventoryManager)->createLog($senderId, $senderType, $recipientId, $recipientType, null, $type, $data, $itemId, $quantity)) {
            throw new \Exception('Failed to log the transfer.');
        }
    }
}
