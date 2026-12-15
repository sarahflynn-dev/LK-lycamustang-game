<?php

namespace App\Services;

use App\Facades\Notifications;
use App\Models\Rank\RankReward;
use App\Models\User\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RankRewardService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Rank Reward Service (Rank Rewards extension by CH3RVB, Newt and Moif)
    |--------------------------------------------------------------------------
    |
    | Handles rank rewards and giving them out.
    |
    */

    /**
     * Creates a rank reward. Its first payout is at the start of the next period.
     *
     * @param array                 $data
     * @param \App\Models\User\User $user
     *
     * @return RankReward|bool
     */
    public function createRankReward($data, $user) {
        DB::beginTransaction();

        try {
            $reward = RankReward::create($this->fields($data) + ['last_rewarded_at' => Carbon::now()]);
            $this->logAdminAction($user, 'Created Rank Reward', 'Created <a href="'.$reward->editUrl.'">'.e($reward->name).'</a>');

            return $this->commitReturn($reward);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Updates a rank reward.
     *
     * @param RankReward            $reward
     * @param array                 $data
     * @param \App\Models\User\User $user
     *
     * @return RankReward|bool
     */
    public function updateRankReward($reward, $data, $user) {
        DB::beginTransaction();

        try {
            $fields = $this->fields($data);
            // Switching on, or changing how often, shouldn't pay out the period already under way.
            if (($fields['is_active'] && !$reward->is_active) || $fields['reward_time'] != $reward->reward_time) {
                $fields['last_rewarded_at'] = Carbon::now();
            }
            $reward->update($fields);
            $this->logAdminAction($user, 'Edited Rank Reward', 'Edited <a href="'.$reward->editUrl.'">'.e($reward->name).'</a>');

            return $this->commitReturn($reward);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes a rank reward.
     *
     * @param RankReward            $reward
     * @param \App\Models\User\User $user
     *
     * @return bool
     */
    public function deleteRankReward($reward, $user) {
        DB::beginTransaction();

        try {
            $this->logAdminAction($user, 'Deleted Rank Reward', 'Deleted '.e($reward->name));
            $reward->delete();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Gives out every reward that's due. Each reward is marked given before members are credited,
     * so a second run (or two at once) can't pay the same period twice.
     *
     * @param Carbon|null $now
     *
     * @return int how many members were credited
     */
    public function giveDueRewards($now = null) {
        $now ??= Carbon::now();
        $credited = 0;

        foreach (RankReward::where('is_active', 1)->pluck('id') as $id) {
            $reward = DB::transaction(function () use ($id, $now) {
                $reward = RankReward::with('rank')->whereKey($id)->lockForUpdate()->first();
                if (!$reward || !$reward->rank || !$reward->isDue($now)) {
                    return null;
                }
                $reward->last_rewarded_at = $now;
                $reward->save();

                return $reward;
            });

            if ($reward) {
                $credited += $this->giveReward($reward);
            }
        }

        return $credited;
    }

    /**
     * Credits a reward to every active member of its rank.
     *
     * @param RankReward $reward
     *
     * @return int how many members were credited
     */
    public function giveReward($reward) {
        $credited = 0;

        foreach (User::visible()->where('rank_id', $reward->rank_id)->get() as $user) {
            DB::beginTransaction();

            try {
                $assets = fillUserAssets($reward->rewardAssets, null, $user, 'Rank Rewards', [
                    'data' => 'Reward for being in the '.$reward->rank->name.' rank',
                ]);
                if ($assets === false) {
                    throw new \Exception('Failed to credit the rewards.');
                }
                Notifications::create('RANK_REWARD', $user, [
                    'rank_name' => e($reward->rank->name),
                    'rewards'   => createRewardsString($assets),
                ]);
                DB::commit();
                $credited++;
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Rank reward '.$reward->id.' for user '.$user->id.': '.$e->getMessage());
            }
        }

        return $credited;
    }

    /**
     * Picks out the saved fields and turns the reward rows into the data column.
     *
     * @param array $data
     *
     * @return array
     */
    private function fields($data) {
        $rows = [];
        foreach ($data['rewardable_type'] ?? [] as $key => $type) {
            $rows[] = [
                'rewardable_type' => $type,
                'rewardable_id'   => (int) ($data['rewardable_id'][$key] ?? 0),
                'quantity'        => (int) ($data['quantity'][$key] ?? 0),
            ];
        }
        if (!$rows) {
            throw new \Exception('Add at least one reward.');
        }

        return [
            'name'        => $data['name'],
            'rank_id'     => $data['rank_id'],
            'reward_time' => (int) $data['reward_time'],
            'is_active'   => !empty($data['is_active']),
            'data'        => json_encode($rows),
        ];
    }
}
