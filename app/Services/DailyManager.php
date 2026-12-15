<?php

namespace App\Services;

use App\Models\Daily\DailyTimer;
use App\Models\User\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DailyManager extends Service {
    /*
    |--------------------------------------------------------------------------
    | Daily Manager (Dailies extension by Cylunny)
    |--------------------------------------------------------------------------
    |
    | Handles collecting dailies.
    |
    */

    /**
     * Collects a daily's reward for the user: checks the timer, takes any fee,
     * moves the user's progress on and gives the reward, all or nothing.
     *
     * @param \App\Models\Daily\Daily $daily
     * @param \App\Models\User\User   $user
     *
     * @return array|null ['assets' => what was given, 'segment' => the wheel segment, if a wheel]
     */
    public function rollDaily($daily, $user) {
        DB::beginTransaction();

        try {
            // Lock the user's row so two quick clicks can't both collect
            User::whereKey($user->id)->lockForUpdate()->first();
            $timer = DailyTimer::where('daily_id', $daily->id)->where('user_id', $user->id)->first();

            if (!$this->canRoll($daily, $timer)) {
                throw new \Exception('You have already collected this reward.');
            }
            if ($daily->type == 'Wheel' && !$daily->wheel) {
                throw new \Exception('This wheel isn\'t set up yet.');
            }

            // Take the fee, if there is one
            if ($daily->hasFee) {
                if (!(new CurrencyManager)->debitCurrency($user, null, ucfirst(__('dailies.daily')).' Fee', 'Paid fee for '.__('dailies.daily').' (<a href="'.$daily->url.'">'.e($daily->name).'</a>)', $daily->currency, $daily->fee)) {
                    throw new \Exception('You don\'t have enough '.$daily->currency->name.' to play.');
                }
            }

            // Move the timer on
            $segment = null;
            if (!$timer) {
                $timer = new DailyTimer(['daily_id' => $daily->id, 'user_id' => $user->id, 'step' => 1]);
            } else {
                $timer->step = $this->getNextStep($daily, $timer);
            }
            if ($daily->type == 'Wheel') {
                $segment = random_int(1, $daily->wheel->segment_number);
                $timer->step = 0;
            }
            $timer->rolled_at = Carbon::now();
            $timer->save();

            // Wheels give the segment's reward, buttons the step's. Step 0 rewards are the fallback.
            $step = $daily->type == 'Wheel' ? $segment : $timer->step;
            $dailyRewards = $daily->rewards()->where('step', $step)->get();
            if (!$dailyRewards->count()) {
                $dailyRewards = $daily->rewards()->where('step', 0)->get();
            }

            $assets = createAssetsArray();
            foreach ($dailyRewards as $dailyReward) {
                $reward = $dailyReward->reward;
                if (!$reward || ($dailyReward->rewardable_type == 'Currency' && !$reward->is_user_owned)) {
                    continue;
                }
                addAsset($assets, $reward, $dailyReward->quantity);
            }

            $assets = fillUserAssets($assets, null, $user, ucfirst(__('dailies.daily')).' Rewards', [
                'data' => 'Received rewards for '.__('dailies.daily').' (<a href="'.$daily->url.'">'.e($daily->name).'</a>)',
            ]);
            if ($assets === false) {
                throw new \Exception('Failed to give out the rewards.');
            }

            $this->commitReturn(true);

            return ['assets' => $assets, 'segment' => $segment];
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }
        $this->rollbackReturn(false);

        return null;
    }

    /**
     * Whether the timer lets the user collect now.
     *
     * @param \App\Models\Daily\Daily           $daily
     * @param \App\Models\Daily\DailyTimer|null $timer
     *
     * @return bool
     */
    public function canRoll($daily, $timer) {
        if (!$timer || !$timer->rolled_at) {
            return true;
        }
        // Dailies that don't loop stop once the last step is collected
        if ($daily->type != 'Wheel' && !$daily->is_loop && $timer->step >= $daily->maxStep) {
            return false;
        }

        return $timer->rolled_at->lt($daily->periodStart);
    }

    /**
     * When the user can collect next, or null if they can collect now (or never again).
     *
     * @param \App\Models\Daily\Daily           $daily
     * @param \App\Models\Daily\DailyTimer|null $timer
     *
     * @return Carbon|null
     */
    public function getDailyCooldown($daily, $timer) {
        if (!$timer || $this->canRoll($daily, $timer) || $this->isFinished($daily, $timer)) {
            return null;
        }

        return $daily->nextDate;
    }

    /**
     * Whether a daily that doesn't loop has been collected all the way through.
     *
     * @param \App\Models\Daily\Daily           $daily
     * @param \App\Models\Daily\DailyTimer|null $timer
     *
     * @return bool
     */
    public function isFinished($daily, $timer) {
        return $timer && $daily->type != 'Wheel' && !$daily->is_loop && $timer->step >= $daily->maxStep;
    }

    /**
     * The step the user moves to when they collect.
     *
     * @param \App\Models\Daily\Daily      $daily
     * @param \App\Models\Daily\DailyTimer $timer
     *
     * @return int
     */
    private function getNextStep($daily, $timer) {
        // A streak starts over if the user missed a whole period
        if ($daily->is_streak && $timer->rolled_at && $timer->rolled_at->lt($daily->previousPeriodStart)) {
            return 1;
        }
        if ($timer->step >= $daily->maxStep) {
            return 1;
        }

        return $timer->step + 1;
    }
}
