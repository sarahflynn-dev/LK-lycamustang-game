<?php

namespace App\Http\Controllers\Admin\Data;

use App\Helpers\ListSort;
use App\Http\Controllers\Controller;
use App\Models\Character\CharacterCategory;
use App\Models\Mission\Mission;
use App\Models\Mission\MissionCategory;
use App\Models\Prerequisite\Prerequisite;
use App\Services\MissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MissionController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Admin / Mission Controller
    |--------------------------------------------------------------------------
    |
    | Handles creation/editing of mission categories and missions.
    |
    */

    /**
     * Shows the mission category index.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        return view('admin.missions.mission_categories', [
            'categories' => MissionCategory::orderBy('sort', 'DESC')->get(),
        ]);
    }

    /**
     * Shows the create mission category page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCreateMissionCategory() {
        return view('admin.missions.create_edit_mission_category', [
            'category' => new MissionCategory,
        ]);
    }

    /**
     * Shows the edit mission category page.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditMissionCategory($id) {
        $category = MissionCategory::find($id);
        if (!$category) {
            abort(404);
        }

        return view('admin.missions.create_edit_mission_category', [
            'category' => $category,
        ]);
    }

    /**
     * Creates or edits a mission category.
     *
     * @param App\Services\MissionService $service
     * @param int|null                    $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCreateEditMissionCategory(Request $request, MissionService $service, $id = null) {
        $id ? $request->validate(MissionCategory::$updateRules) : $request->validate(MissionCategory::$createRules);
        $data = $request->only([
            'name', 'description', 'image', 'remove_image',
        ]);
        if ($id && $service->updateMissionCategory(MissionCategory::find($id), $data, Auth::user())) {
            flash('Category updated successfully.')->success();
        } elseif (!$id && $category = $service->createMissionCategory($data, Auth::user())) {
            flash('Category created successfully.')->success();

            return redirect()->to('admin/data/mission-categories/edit/'.$category->id);
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Gets the mission category deletion modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getDeleteMissionCategory($id) {
        $category = MissionCategory::find($id);

        return view('admin.missions._delete_mission_category', [
            'category' => $category,
        ]);
    }

    /**
     * Deletes a mission category.
     *
     * @param App\Services\MissionService $service
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDeleteMissionCategory(Request $request, MissionService $service, $id) {
        if ($id && $service->deleteMissionCategory(MissionCategory::find($id))) {
            flash('Category deleted successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->to('admin/data/mission-categories');
    }

    /**
     * Sorts mission categories.
     *
     * @param App\Services\MissionService $service
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postSortMissionCategory(Request $request, MissionService $service) {
        if ($service->sortMissionCategory($request->get('sort'))) {
            flash('Category order updated successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**********************************************************************************************

        MISSIONS

    **********************************************************************************************/

    /**
     * Shows the mission category index.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMissionIndex(Request $request) {
        $query = Mission::query();
        $data = $request->only(['mission_category_id', 'name']);
        if (isset($data['mission_category_id']) && $data['mission_category_id'] != 'none') {
            $query->where('mission_category_id', $data['mission_category_id']);
        }
        if (isset($data['name'])) {
            $query->where('name', 'LIKE', '%'.$data['name'].'%');
        }

        return view('admin.missions.missions', [
            'missions'    => ListSort::apply($query, 'oldest')->paginate(20)->appends($request->query()),
            'categories'  => ['none' => 'Any Category'] + MissionCategory::orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
        ]);
    }

    /**
     * Shows the create mission page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCreateMission() {
        return view('admin.missions.create_edit_mission', [
            'mission'             => new Mission,
            'categories'          => ['none' => 'No category'] + MissionCategory::orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'characterCategories' => CharacterCategory::visible(Auth::user())->pluck('name', 'id')->toArray(),
        ]);
    }

    /**
     * Shows the edit mission page.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditMission($id) {
        $mission = Mission::find($id);
        if (!$mission) {
            abort(404);
        }

        return view('admin.missions.create_edit_mission', [
            'mission'             => $mission,
            'categories'          => ['none' => 'No category'] + MissionCategory::orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'characterCategories' => CharacterCategory::visible(Auth::user())->pluck('name', 'id')->toArray(),
        ]);
    }

    /**
     * Creates or edits a mission.
     *
     * @param App\Services\MissionService $service
     * @param int|null                    $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCreateEditMission(Request $request, MissionService $service, $id = null) {
        $request->validate(($id ? Mission::$updateRules : Mission::$createRules) + Prerequisite::$rules, [], Prerequisite::$attributeNames);
        $data = $request->only([
            'name', 'mission_category_id', 'summary', 'description', 'start_at', 'end_at', 'hide_before_start', 'hide_after_end', 'is_active', 'rewardable_type', 'rewardable_id', 'quantity', 'image', 'remove_image', 'prefix', 'hide_submissions', 'staff_only', 'character_category_id', 'character_category_limit', 'facility_only', 'prerequisites',
        ]);
        if ($id && $service->updateMission(Mission::find($id), $data, Auth::user())) {
            flash('Mission updated successfully.')->success();
        } elseif (!$id && $mission = $service->createMission($data, Auth::user())) {
            flash('Mission created successfully.')->success();

            return redirect()->to('admin/data/missions/edit/'.$mission->id);
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }

            return redirect()->back()->withInput();
        }

        return redirect()->back();
    }

    /**
     * Gets the mission deletion modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getDeleteMission($id) {
        $mission = Mission::find($id);

        return view('admin.missions._delete_mission', [
            'mission' => $mission,
        ]);
    }

    /**
     * Deletes a mission.
     *
     * @param App\Services\MissionService $service
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDeleteMission(Request $request, MissionService $service, $id) {
        if ($id && $service->deleteMission(Mission::find($id))) {
            flash('Mission deleted successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->to('admin/data/missions');
    }
}
