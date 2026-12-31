<?php

namespace App\Services;

use App\Helpers\Game;
use App\Models\Character\Character;
use App\Models\Horse\HorseActivityLog;
use App\Models\Horse\HorseState;
use App\Models\Item\ItemTag;
use App\Models\Mustang\Mustang;
use App\Models\Patrol\Patrol;
use App\Models\Patrol\PatrolEvent;
use App\Models\Patrol\PatrolRun;
use App\Models\User\User;
use App\Models\User\UserItem;
use App\Models\Xp\Level;
use Illuminate\Support\Facades\DB;

class PatrolManager extends Service {
    /**
     * Gets what a user can send: their own horses, the Group Horses, their Handlers and their patrol items.
     *
     * @param User $user
     *
     * @return array
     */
    public function options($user) {
        $busy = $this->busy($user);
        $horses = Mustang::ownHorses($user)->with('category', 'horseState')->orderBy('sort', 'DESC')->get()->each(function ($horse) use ($busy) {
            $horse->is_busy = in_array($horse->id, $busy['mustangs']);
            $horse->energy_now = ($horse->horseState ?? new HorseState)->currentEnergy;
        });

        return [
            'horses'      => $horses,
            'groupHorses' => Mustang::groupHorse()->where('is_visible', 1)->with('category')->orderBy('number')->get()->each(fn ($horse) => $horse->is_busy = in_array($horse->id, $busy['mustangs'])),
            'handlers'    => Character::where('user_id', $user->id)->orderBy('name')->get()->each(fn ($handler) => $handler->is_busy = in_array($handler->id, $busy['characters'])),
            'items'       => $this->items($user),
        ];
    }

    /**
     * Lists the patrol items a user has free, with what each does.
     *
     * @param User $user
     *
     * @return \Illuminate\Support\Collection by item ID
     */
    public function items($user) {
        $tags = ItemTag::active()->where('tag', 'patrol')->get()->filter(fn ($tag) => isset(self::ITEM_EFFECTS[$tag->data['effect'] ?? '']))->keyBy('item_id');

        return UserItem::where('user_id', $user->id)->whereIn('item_id', $tags->keys())->where('count', '>', 0)->with('item')->get()
            ->filter(fn ($stack) => $stack->item)->groupBy('item_id')
            ->map(fn ($stacks, $id) => (object) [
                'id'       => $id,
                'name'     => $stacks[0]->item->name,
                'effect'   => $tags[$id]->data['effect'],
                'amount'   => (int) $tags[$id]->data['amount'],
                'quantity' => $stacks->sum(fn ($stack) => max(0, $stack->availableQuantity)),
            ])->filter(fn ($item) => $item->quantity > 0)->sortBy('name');
    }

    /**
     * Sends a patrol out.
     *
     * @param Patrol $patrol
     * @param array  $data   mustang_ids, character_ids and item_id
     * @param User   $user
     *
     * @return bool|PatrolRun
     */
    public function send($patrol, $data, $user) {
        DB::beginTransaction();

        try {
            User::where('id', $user->id)->lockForUpdate()->first();
            $patrol = Patrol::active()->where('id', $patrol->id)->sharedLock()->first();
            if (!$patrol) {
                throw new \Exception('This patrol isn\'t available right now.');
            }
            $limit = Game::setting('patrol_limit');
            if (PatrolRun::where('user_id', $user->id)->whereNull('finished_at')->count() >= $limit) {
                throw new \Exception('You can have '.$limit.' '.($limit == 1 ? 'patrol' : 'patrols').' out at once. Finish one first.');
            }

            $mustangIds = $this->ids($data['mustang_ids'] ?? []);
            $characterIds = $this->ids($data['character_ids'] ?? []);
            if (!$mustangIds || count($mustangIds) > self::MAX_HORSES) {
                throw new \Exception('Please pick 1 or 2 different horses.');
            }
            if (count($characterIds) > self::MAX_HANDLERS) {
                throw new \Exception('Up to '.self::MAX_HANDLERS.' Handlers can go.');
            }
            $busy = $this->busy($user);
            if (array_intersect($mustangIds, $busy['mustangs']) || array_intersect($characterIds, $busy['characters'])) {
                throw new \Exception('Somebody you picked is already out on a patrol.');
            }

            // Horses. Group Horses have every stat at its best, and never get tired.
            $stats = array_fill_keys(array_keys(HorseState::STATS), 0);
            sort($mustangIds);
            foreach ($mustangIds as $id) {
                $horse = Mustang::where('id', $id)->where(fn ($query) => $query->ownHorses($user)->orWhere(fn ($query) => $query->groupHorse()->where('is_visible', 1)))->lockForUpdate()->first();
                if (!$horse) {
                    throw new \Exception('Please pick your own horses or Group Horses. Horses in a trade can\'t go.');
                }
                if ($horse->isGroupHorse) {
                    $stats = array_map(fn () => HorseState::MAX_STAT, $stats);
                    continue;
                }
                $state = HorseManager::lockState($horse);
                if ($patrol->energy) {
                    if ($state->currentEnergy < $patrol->energy) {
                        throw new \Exception($horse->fullName.' needs '.$patrol->energy.' energy for this, and has '.$state->currentEnergy.'.');
                    }
                    $state->useEnergy($patrol->energy);
                    $state->save();
                }
                HorseActivityLog::create(['mustang_id' => $horse->id, 'user_id' => $user->id, 'type' => 'patrol', 'action' => 'patrol', 'amount' => -$patrol->energy, 'day' => today()->toDateString()]);
                foreach ($stats as $stat => $value) {
                    $stats[$stat] = max($value, $state->$stat);
                }
            }
            if (Character::where('user_id', $user->id)->whereIn('id', $characterIds)->count() != count($characterIds)) {
                throw new \Exception('Please pick your own Handlers.');
            }

            $bonus = (count($mustangIds) + count($characterIds) - 1) * Game::setting('patrol_group_bonus');
            $minutes = $patrol->minutes;
            $item = null;
            if (!empty($data['item_id'])) {
                $item = $this->items($user)[(int) $data['item_id']] ?? null;
                if (!$item) {
                    throw new \Exception('You don\'t have that item anymore.');
                }
                HorseManager::spendItem($user, $item->id, 'Used on Patrol', 'Used on '.e($patrol->name));
                if ($item->effect == 'stat') {
                    $stats = array_map(fn ($value) => $value + $item->amount, $stats);
                } elseif ($item->effect == 'rewards') {
                    $bonus += $item->amount;
                } else {
                    $minutes = max(1, (int) ceil($minutes * (100 - $item->amount) / 100));
                }
            }

            $event = random_int(1, 100) <= $patrol->event_chance ? PatrolEvent::where('is_active', 1)->where(fn ($query) => $query->whereNull('patrol_id')->orWhere('patrol_id', $patrol->id))->inRandomOrder()->first() : null;
            $run = PatrolRun::create([
                'user_id'       => $user->id,
                'patrol_id'     => $patrol->id,
                'mustang_ids'   => $mustangIds,
                'character_ids' => $characterIds,
                'stats'         => $stats,
                'item_id'       => $item->id ?? null,
                'bonus'         => $bonus,
                'event_id'      => $event->id ?? null,
                'ends_at'       => now()->addMinutes($minutes),
            ]);

            return $this->commitReturn($run);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Finishes a patrol that's back: settles its event, rolls how it went and gives the rewards.
     *
     * @param int      $id
     * @param int|null $choice which of the event's choices was picked
     * @param User     $user
     *
     * @return bool|PatrolRun
     */
    public function finish($id, $choice, $user) {
        DB::beginTransaction();

        try {
            User::where('id', $user->id)->lockForUpdate()->first();
            $run = PatrolRun::where('id', $id)->where('user_id', $user->id)->lockForUpdate()->first();
            if (!$run) {
                throw new \Exception('That patrol doesn\'t exist.');
            }
            if ($run->finished_at) {
                throw new \Exception('You\'ve already finished this patrol.');
            }
            if (!$run->isBack) {
                throw new \Exception('This patrol isn\'t back yet.');
            }

            $result = ['passed' => true];
            $rewards = $run->patrol->rewards ?? [];
            if ($run->patrol->stat) {
                $result['passed'] = $this->check($run, $run->patrol->stat, $run->patrol->difficulty);
                $rewards = $result['passed'] ? $rewards : ($run->patrol->fail_rewards ?? []);
            }
            if ($run->event) {
                $picked = $choice === null ? null : ($run->event->choices[$choice] ?? null);
                if (!$picked) {
                    throw new \Exception('Please choose what to do first.');
                }
                $passed = $this->check($run, $picked['stat'], $picked['difficulty']);
                $result['event'] = ['text' => $run->event->text, 'choice' => $picked['name'], 'passed' => $passed, 'outcome' => $picked[$passed ? 'pass_text' : 'fail_text']];
                $rewards = array_merge($rewards, $picked[$passed ? 'pass_rewards' : 'fail_rewards']);
            }

            $assets = $this->addBonus($this->rollTables(Level::rewardsToAssets($rewards)), $run->bonus);
            $given = fillUserAssets($assets, null, $user, 'Patrol Rewards', ['data' => 'Brought back from '.e($run->patrol->name), 'notes' => null]);
            if ($given === false) {
                throw new \Exception('The rewards couldn\'t be given. Please try again, or let staff know.');
            }
            $result['rewards'] = array_filter($given) ? createRewardsString($given) : null;
            $run->update(['finished_at' => now(), 'result' => $result]);

            return $this->commitReturn($run);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Gets the chance that a check works: 50% when the stat matches the difficulty, and 1% more or less for every
     * point above or below it. There's always some chance either way.
     *
     * @param PatrolRun   $run
     * @param string|null $stat       null always works
     * @param int         $difficulty
     *
     * @return int
     */
    public function chance($run, $stat, $difficulty) {
        return $stat ? min(95, max(5, 50 + ($run->stats[$stat] ?? 0) - $difficulty)) : 100;
    }

    /**
     * Adds a bonus to how many of each item and currency there are. Where that isn't a whole number, the rest is a
     * chance of one more.
     *
     * @param array $assets
     * @param int   $bonus  percent
     *
     * @return array
     */
    public function addBonus($assets, $bonus) {
        foreach (['items', 'currencies'] as $type) {
            foreach ($assets[$type] ?? [] as $key => $asset) {
                // In hundredths, so that nothing is lost to rounding
                $extra = $asset['quantity'] * $bonus;
                $assets[$type][$key]['quantity'] += intdiv($extra, 100) + (random_int(1, 100) <= $extra % 100 ? 1 : 0);
            }
        }

        return $assets;
    }

    /**
     * Rolls any loot tables, so that the bonus counts for what they give.
     *
     * @param array $assets
     *
     * @return array
     */
    private function rollTables($assets) {
        $tables = $assets['loot_tables'] ?? [];
        unset($assets['loot_tables']);
        foreach ($tables as $table) {
            $assets = mergeAssetsArrays($assets, $table['asset']->roll($table['quantity']));
        }

        return $assets;
    }

    /**
     * Rolls a check.
     *
     * @param PatrolRun   $run
     * @param string|null $stat
     * @param int         $difficulty
     *
     * @return bool
     */
    private function check($run, $stat, $difficulty) {
        return random_int(1, 100) <= $this->chance($run, $stat, $difficulty);
    }

    /**
     * Lists who a user already has out.
     *
     * @param User $user
     *
     * @return array IDs of mustangs and characters
     */
    private function busy($user) {
        $runs = PatrolRun::where('user_id', $user->id)->whereNull('finished_at')->get();

        return ['mustangs' => $runs->pluck('mustang_ids')->flatten()->all(), 'characters' => $runs->pluck('character_ids')->flatten()->all()];
    }

    /**
     * Cleans up a list of IDs: whole numbers, once each, without the empty ones.
     *
     * @param mixed $ids
     *
     * @return array
     */
    private function ids($ids) {
        return array_values(array_unique(array_filter(array_map(fn ($id) => is_scalar($id) ? (int) $id : 0, (array) $ids))));
    }
    /*
    |--------------------------------------------------------------------------
    | Patrol Manager
    |--------------------------------------------------------------------------
    |
    | Sends players' horses and Handlers on Trail Patrols, and gives them what
    | they bring back. The user is locked first, so double clicks can't send or
    | finish a patrol twice.
    |
    */

    /**
     * How many of each can go.
     */
    public const MAX_HORSES = 2;
    public const MAX_HANDLERS = 3;

    /**
     * What a "patrol" item can do.
     */
    public const ITEM_EFFECTS = [
        'stat'    => 'Raise every stat for the patrol (points)',
        'rewards' => 'Bring back more rewards (%)',
        'time'    => 'Make the trip shorter (%)',
    ];
}
