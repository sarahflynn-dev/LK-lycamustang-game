<?php

namespace App\Services;

use App\Facades\Notifications;
use App\Models\Facility\FacilityLevel;
use App\Models\Facility\FacilityLevelClaim;
use Illuminate\Support\Facades\DB;

class FacilityLevelService extends XpService {
    /*
    |--------------------------------------------------------------------------
    | Facility Level Service
    |--------------------------------------------------------------------------
    |
    | A Facility's level comes from the combined XP of the mustangs registered to
    | its owner. Staff set the levels, and each one rewards a user once.
    |
    */

    /**
     * Gets a user's Facility XP, level and next level.
     *
     * @param \App\Models\User\User $user
     *
     * @return array
     */
    public static function progress($user) {
        $xp = self::xpOf($user);
        $levels = FacilityLevel::orderBy('xp')->get();
        $level = $levels->where('xp', '<=', $xp)->last();
        $next = $levels->firstWhere('xp', '>', $xp);
        $from = $level->xp ?? 0;

        return ['xp' => $xp, 'level' => $level, 'next' => $next, 'percent' => $next ? (int) floor(($xp - $from) / ($next->xp - $from) * 100) : 100];
    }

    /**
     * Adds up the XP of a user's own mustangs. Group Horses don't count.
     *
     * @param \App\Models\User\User $user
     *
     * @return int
     */
    public static function xpOf($user) {
        return (int) $user->mustangs()->groupHorse(false)->sum('xp');
    }

    /**
     * Gives the rewards for every level a user's open Facility has reached and hasn't been paid for.
     * Throws if a reward can't be given, so that it's undone with whatever earned it.
     *
     * @param \App\Models\User\User $user
     */
    public function giveRewards($user) {
        if (!$user->settings()->value('has_facility')) {
            return;
        }
        $levels = FacilityLevel::where('xp', '<=', self::xpOf($user))->whereNotIn('id', FacilityLevelClaim::where('user_id', $user->id)->select('level_id'))->orderBy('xp')->get();

        foreach ($levels as $level) {
            if (!$level->rewardText) {
                continue;
            }
            DB::transaction(function () use ($level, $user) {
                // Only one of two requests at once can add this
                if (!FacilityLevelClaim::insertOrIgnore(['user_id' => $user->id, 'level_id' => $level->id, 'created_at' => now(), 'updated_at' => now()])) {
                    return;
                }
                $given = fillUserAssets($level->rewardAssets, null, $user, 'Facility Level Rewards', ['data' => 'Reward for their Facility reaching '.e($level->name), 'notes' => null]);
                if ($given === false) {
                    throw new \Exception('Failed to give the rewards for '.$level->name.'.');
                }
                Notifications::create('FACILITY_LEVEL_REWARD', $user, ['level_name' => e($level->name), 'rewards' => createRewardsString($given)]);
            });
        }
    }

    /**
     * Saves the levels. Levels that are left out are removed.
     *
     * @param array                 $data
     * @param \App\Models\User\User $user
     *
     * @return bool
     */
    public function updateLevels($data, $user) {
        DB::beginTransaction();

        try {
            if (empty($data['complete'])) {
                throw new \Exception('Nothing was saved, as part of the form didn\'t arrive. Please reload the page and try again.');
            }
            $this->saveLevels(FacilityLevel::class, $this->readLevels($data['levels'] ?? []));
            if (!$this->logAdminAction($user, 'Edited Facility Levels', 'Edited the Facility levels')) {
                throw new \Exception('Failed to log admin action.');
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }
}
