<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Rank\Rank;
use App\Models\Rank\RankReward;
use App\Services\RankRewardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RankRewardController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Admin / Rank Reward Controller (Rank Rewards extension)
    |--------------------------------------------------------------------------
    |
    | Handles creating and editing rank rewards.
    |
    */

    /**
     * Shows the rank reward index.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        return view('admin.rank_rewards.rank_rewards', [
            'rankRewards' => RankReward::with('rank')->orderBy('name')->paginate(30),
        ]);
    }

    /**
     * Shows the create rank reward page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCreateRankReward() {
        return $this->form(new RankReward(['reward_time' => 2, 'is_active' => 1]));
    }

    /**
     * Shows the edit rank reward page.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditRankReward($id) {
        return $this->form(RankReward::findOrFail($id));
    }

    /**
     * Creates or edits a rank reward.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCreateEditRankReward(Request $request, RankRewardService $service, $id = null) {
        $request->validate(RankReward::$rules, RankReward::$messages);
        $data = $request->only(['name', 'rank_id', 'is_active', 'reward_time', 'rewardable_type', 'rewardable_id', 'quantity']);

        if ($id && $service->updateRankReward(RankReward::findOrFail($id), $data, Auth::user())) {
            flash('Rank reward updated successfully.')->success();
        } elseif (!$id && $reward = $service->createRankReward($data, Auth::user())) {
            flash('Rank reward created successfully.')->success();

            return redirect()->to($reward->editUrl);
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }

            return redirect()->back()->withInput();
        }

        return redirect()->back();
    }

    /**
     * Gets the delete rank reward modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getDeleteRankReward($id) {
        return view('admin.rank_rewards._delete_rank_reward', [
            'rankReward' => RankReward::find($id),
        ]);
    }

    /**
     * Deletes a rank reward.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDeleteRankReward(RankRewardService $service, $id) {
        if ($service->deleteRankReward(RankReward::findOrFail($id), Auth::user())) {
            flash('Rank reward deleted successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->to('admin/rank-rewards');
    }

    /**
     * The create/edit form.
     *
     * @param RankReward $rankReward
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    private function form($rankReward) {
        return view('admin.rank_rewards.create_edit_rank_reward', [
            'rankReward' => $rankReward,
            'ranks'      => Rank::orderBy('sort', 'DESC')->pluck('name', 'id'),
        ]);
    }
}
