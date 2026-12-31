<?php

namespace App\Services;

use App\Helpers\Game;
use App\Models\Horse\HorseActivityLog;
use App\Models\Horse\HorseState;
use App\Models\Item\ItemTag;
use App\Models\Mustang\Mustang;
use App\Models\User\User;
use App\Models\User\UserItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class HorseManager extends Service {
    /**
     * Everything the herd page needs to show each horse.
     *
     * @param \Illuminate\Support\Collection $mustangs
     * @param User                           $user
     *
     * @return array states, raises (today, by stat), care (done today) by horse, and items by care action
     */
    public function herd($mustangs, $user) {
        $ids = $mustangs->pluck('id');
        $states = HorseState::whereIn('mustang_id', $ids)->get()->keyBy('mustang_id');
        $logs = HorseActivityLog::whereIn('mustang_id', $ids)->where('day', Carbon::today()->toDateString())->get()->groupBy('mustang_id');

        return [
            'states' => $mustangs->mapWithKeys(fn ($mustang) => [$mustang->id => $states[$mustang->id] ?? new HorseState(['mustang_id' => $mustang->id])]),
            'raises' => $mustangs->mapWithKeys(fn ($mustang) => [$mustang->id => ($logs[$mustang->id] ?? collect())->where('type', 'train')->where('amount', '>', 0)->countBy('action')]),
            'care'   => $mustangs->mapWithKeys(fn ($mustang) => [$mustang->id => ($logs[$mustang->id] ?? collect())->where('type', 'care')->pluck('action')->all()]),
            'items'  => $this->careItems($user),
        ];
    }

    /**
     * Lists the care items a user has, by what they're for.
     *
     * @param User $user
     *
     * @return \Illuminate\Support\Collection action => items, each with how many the user has free
     */
    public function careItems($user) {
        $actions = ItemTag::active()->where('tag', 'care')->get()->mapWithKeys(fn ($tag) => [$tag->item_id => $tag->data['action'] ?? null])->filter();

        return UserItem::where('user_id', $user->id)->whereIn('item_id', $actions->keys())->where('count', '>', 0)->with('item')->get()
            ->filter(fn ($stack) => $stack->item)->groupBy('item_id')
            ->map(fn ($stacks, $itemId) => (object) ['id' => $itemId, 'name' => $stacks[0]->item->name, 'action' => $actions[$itemId], 'quantity' => $stacks->sum(fn ($stack) => max(0, $stack->availableQuantity))])
            ->filter(fn ($item) => $item->quantity > 0)->sortBy('name')->groupBy('action');
    }

    /**
     * Cares for a horse, using up an item.
     *
     * @param int      $id
     * @param string   $action
     * @param int|null $itemId which item to use, or null for the first one
     * @param User     $user
     *
     * @return bool|string what happened
     */
    public function care($id, $action, $itemId, $user) {
        DB::beginTransaction();

        try {
            if (!isset(self::CARE[$action])) {
                throw new \Exception('Please pick a kind of care.');
            }
            [$mustang, $state] = $this->lock($id, $user);
            $today = Carbon::today();
            $done = HorseActivityLog::where('mustang_id', $mustang->id)->where('type', 'care')->where('day', $today->toDateString())->pluck('action');
            if ($done->contains($action)) {
                throw new \Exception($mustang->name.' has already had this today.');
            }

            $items = $this->careItems($user)[$action] ?? collect();
            $item = $itemId ? $items->firstWhere('id', $itemId) : $items->first();
            if (!$item) {
                throw new \Exception('You don\'t have an item for this.');
            }
            self::spendItem($user, $item->id, 'Horse Care', self::CARE[$action]['done'].' '.$mustang->displayName);
            HorseActivityLog::create(['mustang_id' => $mustang->id, 'user_id' => $user->id, 'type' => 'care', 'action' => $action, 'item_id' => $item->id, 'day' => $today->toDateString()]);

            $message = self::CARE[$action]['done'].' '.$mustang->name.' with '.$item->name.'.';
            if ($done->push($action)->unique()->count() == count(self::CARE)) {
                $state->care_streak = $state->currentStreak + 1;
                $state->care_day = $today;
                $state->save();
                $message .= ' That\'s all of today\'s care: '.$state->care_streak.' '.($state->care_streak == 1 ? 'day' : 'days').' in a row.';
            }

            return $this->commitReturn($message);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Trains one of a horse's stats.
     *
     * @param int    $id
     * @param string $stat
     * @param User   $user
     *
     * @return bool|string what happened
     */
    public function train($id, $stat, $user) {
        DB::beginTransaction();

        try {
            if (!isset(HorseState::STATS[$stat])) {
                throw new \Exception('Please pick what to train.');
            }
            $name = HorseState::STATS[$stat];
            [$mustang, $state] = $this->lock($id, $user);
            if ($state->$stat >= HorseState::MAX_STAT) {
                throw new \Exception($mustang->name.'\'s '.$name.' is already at its best.');
            }
            $today = Carbon::today()->toDateString();
            if (HorseActivityLog::where('mustang_id', $mustang->id)->where('type', 'train')->where('action', $stat)->where('day', $today)->where('amount', '>', 0)->count() >= Game::setting('train_daily_limit')) {
                throw new \Exception($mustang->name.'\'s '.$name.' can\'t go up any more today.');
            }

            $state->useEnergy(Game::setting('train_energy'));
            $gain = min(HorseState::MAX_STAT - $state->$stat, $this->roll($this->chances($state->$stat, $state->hasCareBonus)));
            $state->$stat += $gain;
            $state->save();
            HorseActivityLog::create(['mustang_id' => $mustang->id, 'user_id' => $user->id, 'type' => 'train', 'action' => $stat, 'amount' => $gain, 'day' => $today]);

            if ($gain) {
                (new XpManager)->giveActivityXp($mustang, Game::setting('train_xp'));
            }

            return $this->commitReturn($gain ? $mustang->name.'\'s '.$name.' went up by '.$gain.' to '.$state->$stat.'.' : $mustang->name.' worked hard, but '.$name.' didn\'t go up this time.');
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Gets the chance of each training result.
     *
     * @param int  $value    the stat now
     * @param bool $hasBonus
     *
     * @return array points gained => percent. Every one is at least 1.
     */
    public function chances($value, $hasBonus) {
        $tier = collect(self::TIERS)->search(fn ($top) => $value < $top);
        $chances = [1 => Game::setting($tier.'_1'), 2 => Game::setting($tier.'_2'), 3 => Game::setting($tier.'_3')];
        $total = array_sum($chances);
        // Good care multiplies the chance of going up, but there's always at least a 1% chance that it doesn't
        $scale = $hasBonus ? min(99 / $total, 1 + Game::setting('care_bonus') / 100) : min(1, 99 / $total);
        $chances = array_map(fn ($chance) => max(1, $chance * $scale), $chances);

        return [0 => 100 - array_sum($chances)] + $chances;
    }

    /**
     * Rolls how much a stat goes up.
     *
     * @param array $chances from chances()
     *
     * @return int
     */
    public function roll($chances) {
        $roll = random_int(1, 1000000) / 10000;
        foreach ($chances as $gain => $chance) {
            $roll -= $chance;
            if ($roll <= 0) {
                return $gain;
            }
        }

        return 0;
    }

    /**
     * Uses up one of an item a user has free.
     *
     * @param User   $user
     * @param int    $itemId
     * @param string $type   for the item's log
     * @param string $note
     */
    public static function spendItem($user, $itemId, $type, $note) {
        $stack = UserItem::where('user_id', $user->id)->where('item_id', $itemId)->where('count', '>', 0)->lockForUpdate()->get()->first(fn ($stack) => $stack->availableQuantity > 0);
        if (!$stack || !(new InventoryManager)->debitStack($user, $type, ['data' => $note], $stack, 1)) {
            throw new \Exception('You don\'t have that item anymore.');
        }
    }

    /**
     * Locks a user, one of their horses and its state.
     *
     * @param int  $id
     * @param User $user
     *
     * @return array the horse and its state
     */
    public function lock($id, $user) {
        User::where('id', $user->id)->lockForUpdate()->first();
        $mustang = Mustang::ownHorses($user)->where('id', $id)->lockForUpdate()->first();
        if (!$mustang) {
            throw new \Exception('Please pick one of your own horses. Horses in a trade can\'t do this.');
        }

        return [$mustang, self::lockState($mustang)];
    }

    /**
     * Locks a horse's state, making it first if needed. The horse has to be locked already.
     *
     * @param Mustang $mustang
     *
     * @return HorseState
     */
    public static function lockState($mustang) {
        HorseState::firstOrCreate(['mustang_id' => $mustang->id]);

        return HorseState::where('mustang_id', $mustang->id)->lockForUpdate()->first();
    }
    /*
    |--------------------------------------------------------------------------
    | Horse Manager
    |--------------------------------------------------------------------------
    |
    | Looks after each horse's daily care and training. The user is always locked
    | first, then the horse, so double clicks can't spend or earn twice.
    | Days start at midnight, site time.
    |
    */

    /**
     * The daily care: action => name and icon. Each uses up an item with the "care" tag set to it.
     */
    public const CARE = [
        'feed'  => ['name' => 'Feed', 'done' => 'Fed', 'icon' => 'fas fa-wheat-awn'],
        'water' => ['name' => 'Water', 'done' => 'Watered', 'icon' => 'fas fa-droplet'],
        'groom' => ['name' => 'Groom', 'done' => 'Groomed', 'icon' => 'fas fa-brush'],
        'rest'  => ['name' => 'Rest', 'done' => 'Rested', 'icon' => 'fas fa-bed'],
    ];

    /**
     * The training chances that apply up to each stat value: the start of their setting names => the first stat above them.
     */
    public const TIERS = ['train_a' => 30, 'train_b' => 60, 'train_c' => 85, 'train_d' => 101];
}
