<?php

namespace App\Services;

use App\Facades\Notifications;
use App\Models\Currency\Currency;
use App\Models\Mustang\BreedingSlot;
use App\Models\Mustang\Mustang;
use App\Models\Trade;
use App\Models\User\User;
use Illuminate\Support\Facades\DB;

class BreedingSlotManager extends Service {
    /*
    |--------------------------------------------------------------------------
    | Breeding Slot Manager
    |--------------------------------------------------------------------------
    |
    | Handles giving, selling and trading breeding slots. Giving one away needs an open Facility, both to start and
    | to finish. Returning one to the horse's owner doesn't, and neither does getting one.
    |
    */

    /**
     * Reserves one of a horse's free slots for another user.
     *
     * @param array   $data    recipient_id, currency_id and price
     * @param Mustang $mustang
     * @param User    $user
     *
     * @return bool
     */
    public function reserve($data, $mustang, $user) {
        return $this->attempt(function () use ($data, $mustang, $user) {
            $slot = $this->takeFree($mustang->id, $user);
            $this->offer($slot, $data, $user);
        });
    }

    /**
     * Offers a slot the user holds to another user.
     *
     * @param array $data recipient_id, currency_id and price
     * @param int   $id
     * @param User  $user
     *
     * @return bool
     */
    public function passOn($data, $id, $user) {
        return $this->attempt(function () use ($data, $id, $user) {
            $this->offer($this->held($id, $user), $data, $user);
        });
    }

    /**
     * Accepts an offered slot, paying its price.
     *
     * @param array $data currency_id and price, as the user saw them
     * @param int   $id
     * @param User  $user
     *
     * @return bool
     */
    public function accept($data, $id, $user) {
        return $this->attempt(function () use ($data, $id, $user) {
            $slot = $this->lock($id);
            if (!$slot || $slot->offered_to_id != $user->id) {
                throw new \Exception('That slot isn\'t being offered to you anymore.');
            }
            if ((int) ($data['price'] ?? 0) != $slot->price || ($slot->price && ($data['currency_id'] ?? null) != $slot->currency_id)) {
                throw new \Exception('The price has changed. Please check it and try again.');
            }
            $giver = $slot->giver;
            $this->check($slot, $giver, $user);

            if ($slot->price) {
                $manager = new CurrencyManager;
                if (!$manager->debitCurrency($user, null, null, null, $slot->currency, $slot->price)) {
                    throw new \Exception($manager->errors()->first());
                }
                if (!$manager->creditCurrency($user, $giver, 'Breeding Slot Sale', $slot->displayName, $slot->currency, $slot->price)) {
                    throw new \Exception($manager->errors()->first());
                }
            }
            $this->move($slot, $giver, $user, $slot->price ? 'Breeding Slot Sold' : 'Breeding Slot Given');
            $this->notify('BREEDING_SLOT_ACCEPTED', $giver, $user, $slot);
        });
    }

    /**
     * Ends an offer: the user it's for declines it, or the user who made it takes it back.
     *
     * @param int  $id
     * @param User $user
     *
     * @return bool
     */
    public function cancelOffer($id, $user) {
        return $this->attempt(function () use ($id, $user) {
            $slot = $this->lock($id);
            if (!$slot || !$slot->offered_to_id || !in_array($user->id, [$slot->offered_to_id, $slot->offered_by_id])) {
                throw new \Exception('That offer isn\'t open anymore.');
            }
            $isDeclined = $slot->offered_to_id == $user->id;
            $this->notify('BREEDING_SLOT_ENDED', $isDeclined ? $slot->offeredBy : $slot->offeredTo, $user, $slot, ['action' => $isDeclined ? 'declined' : 'took back their offer of']);
            $this->clearOffer($slot);
        });
    }

    /**
     * Gives a slot back to the horse's owner.
     *
     * @param int  $id
     * @param User $user
     *
     * @return bool
     */
    public function giveBack($id, $user) {
        return $this->attempt(function () use ($id, $user) {
            $slot = $this->held($id, $user);
            $owner = $slot->mustang->user;
            if (!$owner || $owner->id == $user->id) {
                throw new \Exception('There\'s nobody to give that slot back to.');
            }
            $this->move($slot, $user, $owner, 'Breeding Slot Returned');
            $this->notify('BREEDING_SLOT_ENDED', $owner, $user, $slot, ['action' => 'gave back']);
        });
    }

    /**
     * Opens a trade that asks a slot's holder to return it. The owner can add a refund, and both have to confirm.
     *
     * @param int  $id
     * @param User $user
     *
     * @return bool|Trade
     */
    public function askBack($id, $user) {
        return $this->attempt(function () use ($id, $user) {
            $slot = $this->lock($id);
            if (!$slot || !$slot->holder_id || $slot->holder_id == $user->id || $slot->mustang->user_id != $user->id) {
                throw new \Exception('You can only ask for slots of your own horses that someone else has.');
            }
            if ($slot->offered_to_id || $slot->trade_id) {
                throw new \Exception('That slot is being offered or traded at the moment.');
            }

            $trade = Trade::create([
                'sender_id'              => $user->id,
                'recipient_id'           => $slot->holder_id,
                'status'                 => 'Open',
                'comments'               => 'Asking for the breeding slot for '.$slot->mustang->fullName.' back.',
                'is_sender_confirmed'    => 0,
                'is_recipient_confirmed' => 0,
                'data'                   => json_encode(['sender' => [], 'recipient' => ['breeding_slots' => [$slot->id => 1]]]),
            ]);
            $slot->update(['trade_id' => $trade->id]);
            Notifications::create('TRADE_RECEIVED', $slot->holder, [
                'sender_url'  => $user->url,
                'sender_name' => $user->name,
                'trade_id'    => $trade->id,
            ]);

            return $trade;
        });
    }

    /**********************************************************************************************

        TRADES
        These throw, and run inside the trade's own transaction.

    **********************************************************************************************/

    /**
     * What a user can put in a trade: the slots they hold, and their horses with free ones.
     *
     * @param User       $user
     * @param Trade|null $trade the trade being edited
     *
     * @return array slots, and horses with slots_free
     */
    public function tradeOptions($user, $trade = null) {
        $slots = BreedingSlot::usableBy($user)->with('mustang')->get()->filter(fn ($slot) => $slot->mustang && !$slot->mustang->trashed());
        $attached = $trade ? $this->attached($trade, $user)->with('mustang')->get() : collect();
        $horses = $user->isWildHerd ? collect() : Mustang::ownHorses($user)->get()
            ->each(fn ($mustang) => $mustang->slots_free = BreedingManager::freeSlots($mustang))->where('slots_free', '>', 0)->values();

        return ['slots' => $attached->concat($slots), 'attached' => $attached->pluck('id')->all(), 'horses' => $horses];
    }

    /**
     * Sets the slots on a user's side of a trade.
     *
     * @param Trade $trade
     * @param User  $user
     * @param array $data  breeding_slot_id, a list of slots, and breeding_slot_count, how many free ones from each horse
     *
     * @return \Illuminate\Support\Collection
     */
    public function setTradeSlots($trade, $user, $data) {
        $partner = $trade->sender_id == $user->id ? $trade->recipient : $trade->sender;
        $ids = array_unique(array_map('intval', (array) ($data['breeding_slot_id'] ?? [])));
        $slots = collect();

        foreach ($this->attached($trade, $user)->lockForUpdate()->get() as $slot) {
            if (in_array($slot->id, $ids)) {
                $slots->push($slot);
            } else {
                $this->untrade($slot);
            }
        }
        foreach (array_diff($ids, $slots->pluck('id')->all()) as $id) {
            $slots->push($this->held($id, $user));
        }
        foreach ((array) ($data['breeding_slot_count'] ?? []) as $mustangId => $count) {
            for ($i = 0; $i < min(max((int) $count, 0), max(BreedingManager::SLOTS)); $i++) {
                $slots->push($this->takeFree($mustangId, $user));
            }
        }

        foreach ($slots as $slot) {
            $this->check($slot, $user, $partner);
            $slot->update(['trade_id' => $trade->id]);
        }

        return $slots;
    }

    /**
     * Checks that every slot in a trade can still change hands.
     *
     * @param Trade $trade
     */
    public function checkTrade($trade) {
        foreach ($this->tradeSlots($trade) as [$slot, $giver, $receiver]) {
            $this->check($slot, $giver, $receiver);
        }
    }

    /**
     * Hands over every slot in a trade.
     *
     * @param Trade $trade
     */
    public function completeTrade($trade) {
        foreach ($this->tradeSlots($trade) as [$slot, $giver, $receiver]) {
            $this->check($slot, $giver, $receiver);
            $this->move($slot, $giver, $receiver, 'Breeding Slot Traded');
        }
    }

    /**
     * Releases every slot in a trade that isn't going ahead.
     *
     * @param Trade $trade
     */
    public function cancelTrade($trade) {
        BreedingSlot::where('trade_id', $trade->id)->lockForUpdate()->get()->each(fn ($slot) => $this->untrade($slot));
    }

    /**********************************************************************************************

        HORSES

    **********************************************************************************************/

    /**
     * Ends what a horse's old owner had started with its slots. Ones other users already have aren't affected.
     *
     * @param Mustang $mustang
     */
    public static function ownerChanged($mustang) {
        foreach (BreedingSlot::reserved()->where('mustang_id', $mustang->id)->whereNull('holder_id')->get() as $slot) {
            $slot->update(['released_at' => now(), 'offered_to_id' => null]);
        }
    }

    /**********************************************************************************************

        HELPERS

    **********************************************************************************************/

    /**
     * Runs an action in a transaction.
     *
     * @param callable $action
     *
     * @return mixed what it returns, or true
     */
    private function attempt($action) {
        DB::beginTransaction();

        try {
            return $this->commitReturn($action() ?? true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Locks a slot and its horse, if it's still reserved and the horse is still there.
     *
     * @param int $id
     *
     * @return BreedingSlot|null
     */
    private function lock($id) {
        // The horse first, as breeding does
        Mustang::where('id', BreedingSlot::where('id', $id)->value('mustang_id'))->lockForUpdate()->first();
        $slot = BreedingSlot::reserved()->where('id', $id)->lockForUpdate()->first();

        return $slot && $slot->mustang && !$slot->mustang->trashed() ? $slot : null;
    }

    /**
     * Locks a slot the user holds and isn't giving away yet.
     *
     * @param int  $id
     * @param User $user
     *
     * @return BreedingSlot
     */
    private function held($id, $user) {
        $slot = $this->lock($id);
        if (!$slot || $slot->holder_id != $user->id || $slot->offered_to_id || $slot->trade_id) {
            throw new \Exception('You don\'t have that slot, or it\'s already being offered or traded.');
        }

        return $slot;
    }

    /**
     * Sets aside one of the free slots of a user's own horse.
     *
     * @param int  $mustangId
     * @param User $user
     *
     * @return BreedingSlot
     */
    private function takeFree($mustangId, $user) {
        $mustang = Mustang::ownHorses($user)->where('id', $mustangId)->lockForUpdate()->first();
        if (!$mustang) {
            throw new \Exception('Please pick one of your own horses that isn\'t in a trade.');
        }
        if (!BreedingManager::freeSlots($mustang)) {
            throw new \Exception($mustang->fullName.' has no free breeding slots left this month.');
        }

        return BreedingSlot::create(['mustang_id' => $mustang->id, 'offered_by_id' => $user->id, 'counted_at' => now()]);
    }

    /**
     * Offers a slot to a user.
     *
     * @param BreedingSlot $slot
     * @param array        $data
     * @param User         $user
     */
    private function offer($slot, $data, $user) {
        $recipient = User::find($data['recipient_id'] ?? null);
        if (!$recipient || $recipient->id == $user->id) {
            throw new \Exception('Please pick another user.');
        }
        if ($recipient->is_banned || $recipient->is_deactivated) {
            throw new \Exception('That user can\'t be given a slot.');
        }
        $this->check($slot, $user, $recipient, true);

        $price = (int) ($data['price'] ?? 0);
        $currency = null;
        if ($price < 0) {
            throw new \Exception('The price can\'t be less than nothing.');
        }
        if ($price) {
            $currency = Currency::where('id', $data['currency_id'] ?? null)->where('is_user_owned', 1)->where('allow_user_to_user', 1)->first();
            if (!$currency) {
                throw new \Exception('Please pick a currency for the price.');
            }
        }

        $slot->update(['offered_by_id' => $user->id, 'offered_to_id' => $recipient->id, 'currency_id' => $currency?->id, 'price' => $price]);
        $this->notify('BREEDING_SLOT_OFFERED', $recipient, $user, $slot, ['price' => $price ? 'for '.$currency->display($price) : 'as a gift']);
    }

    /**
     * Checks that a slot can go from one user to another: it's still theirs to give, and they have an open Facility.
     *
     * @param BreedingSlot $slot
     * @param User         $giver
     * @param User         $receiver
     * @param bool         $isStart
     */
    private function check($slot, $giver, $receiver, $isStart = false) {
        $mustang = $slot->mustang;
        $isGivers = $slot->holder_id ? $slot->holder_id == $giver->id : ($mustang && $mustang->user_id == $giver->id);
        if ($slot->released_at || $slot->breeding_id || !$mustang || $mustang->trashed() || !$isGivers) {
            throw new \Exception('One of the breeding slots isn\'t available anymore.');
        }
        // Returning one to the horse's owner doesn't need a Facility
        if ($mustang->user_id != $receiver->id && User::find($giver->id)->isWildHerd) {
            throw new \Exception($isStart ? 'You need an open Facility to give away breeding slots.' : e($giver->name).' needs an open Facility to finish this.');
        }
    }

    /**
     * Moves a slot to another user. Back with the horse's owner, it's an ordinary slot again if it was taken from this
     * month's. An older one is kept as an extra slot, so it isn't lost.
     *
     * @param BreedingSlot $slot
     * @param User         $giver
     * @param User         $receiver
     * @param string       $log
     */
    private function move($slot, $giver, $receiver, $log) {
        $isReturned = $slot->mustang->user_id == $receiver->id && $slot->counted_at->gt(BreedingManager::slotsSince($slot->mustang));
        $slot->update([
            'holder_id'     => $receiver->id,
            'counted_at'    => $slot->holder_id ? $slot->counted_at : now(),
            'released_at'   => $isReturned ? now() : null,
            'offered_by_id' => null, 'offered_to_id' => null, 'currency_id' => null, 'price' => 0, 'trade_id' => null,
        ]);
        (new MustangManager)->createLog($giver->id, null, $receiver->id, null, $slot->mustang_id, $log, 'To '.$receiver->displayName, 'mustang');
    }

    /**
     * Ends an offer. The slot stays with its holder, or goes back to being an ordinary one.
     *
     * @param BreedingSlot $slot
     */
    private function clearOffer($slot) {
        $slot->update([
            'offered_by_id' => $slot->holder_id ? null : $slot->offered_by_id,
            'offered_to_id' => null, 'currency_id' => null, 'price' => 0,
            'released_at'   => $slot->holder_id ? null : now(),
        ]);
    }

    /**
     * Takes a slot out of a trade.
     *
     * @param BreedingSlot $slot
     */
    private function untrade($slot) {
        $slot->update(['trade_id' => null, 'released_at' => $slot->holder_id ? $slot->released_at : ($slot->released_at ?? now())]);
    }

    /**
     * A user's slots in a trade.
     *
     * @param Trade $trade
     * @param User  $user
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    private function attached($trade, $user) {
        return BreedingSlot::where('trade_id', $trade->id)
            ->where(fn ($query) => $query->where('holder_id', $user->id)->orWhere(fn ($query) => $query->whereNull('holder_id')->where('offered_by_id', $user->id)));
    }

    /**
     * Every slot in a trade, with who's giving and getting it.
     *
     * @param Trade $trade
     *
     * @return array
     */
    private function tradeSlots($trade) {
        $slots = [];
        foreach (['sender' => 'recipient', 'recipient' => 'sender'] as $from => $to) {
            foreach (array_keys($trade->data[$from]['breeding_slots'] ?? []) as $id) {
                $slot = BreedingSlot::where('id', $id)->where('trade_id', $trade->id)->lockForUpdate()->first();
                if (!$slot) {
                    throw new \Exception('One of the breeding slots isn\'t available anymore.');
                }
                $slots[] = [$slot, $trade->{$from}, $trade->{$to}];
            }
        }

        return $slots;
    }

    /**
     * Tells a user about a slot.
     *
     * @param string       $type
     * @param User|null    $recipient
     * @param User         $sender
     * @param BreedingSlot $slot
     * @param array        $data
     */
    private function notify($type, $recipient, $sender, $slot, $data = []) {
        if ($recipient) {
            Notifications::create($type, $recipient, $data + [
                'sender_url'   => $sender->url,
                'sender_name'  => $sender->name,
                'mustang_url'  => $slot->mustang->url,
                'mustang_name' => e($slot->mustang->fullName),
            ]);
        }
    }
}
