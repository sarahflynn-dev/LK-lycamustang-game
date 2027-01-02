<?php

namespace App\Http\Controllers;

use App\Helpers\ListSort;
use App\Models\Mission\Mission;
use App\Models\Mission\MissionCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MissionsController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Missions Controller
    |--------------------------------------------------------------------------
    |
    | Displays information about missions as entered in the admin panel.
    | Pages displayed by this controller form the Missions section of the site.
    |
    */

    /**
     * Shows the index page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        return view('missions.index');
    }

    /**
     * Shows the mission categories page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMissionCategories(Request $request) {
        $query = MissionCategory::query();
        $name = $request->get('name');
        if ($name) {
            $query->where('name', 'LIKE', '%'.$name.'%');
        }

        return view('missions.mission_categories', [
            'categories' => ListSort::apply($query, 'default')->paginate(20)->appends($request->query()),
        ]);
    }

    /**
     * Shows the missions page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMissions(Request $request) {
        $query = Mission::active()->staffOnly(Auth::check() ? Auth::user() : null)->with('category', 'prerequisites');
        $data = $request->only(['mission_category_id', 'name', 'sort', 'open_missions']);
        if (isset($data['mission_category_id']) && $data['mission_category_id'] != 'none') {
            if ($data['mission_category_id'] == 'withoutOption') {
                $query->whereNull('mission_category_id');
            } else {
                $query->where('mission_category_id', $data['mission_category_id']);
            }
        }
        if (isset($data['name'])) {
            $query->where('name', 'LIKE', '%'.$data['name'].'%');
        }

        if (isset($data['open_missions'])) {
            switch ($data['open_missions']) {
                case 'open':
                    $query->open(true);
                    break;
                case 'closed':
                    $query->open(false);
                    break;
                case 'any':
                default:
                    // Don't filter
                    break;
            }
        }

        if (isset($data['sort'])) {
            switch ($data['sort']) {
                case 'alpha':
                    $query->sortAlphabetical();
                    break;
                case 'alpha-reverse':
                    $query->sortAlphabetical(true);
                    break;
                case 'category':
                    $query->sortCategory();
                    break;
                case 'newest':
                    $query->sortNewest();
                    break;
                case 'oldest':
                    $query->sortOldest();
                    break;
                case 'start':
                    $query->sortStart();
                    break;
                case 'start-reverse':
                    $query->sortStart(true);
                    break;
                case 'end':
                    $query->sortEnd();
                    break;
                case 'end-reverse':
                    $query->sortEnd(true);
                    break;
            }
        } else {
            $query->sortCategory();
        }

        return view('missions.missions', [
            'missions'    => $query->paginate(20)->appends($request->query()),
            'categories'  => ['none' => 'Any Category'] + ['withoutOption' => 'Without Category'] + MissionCategory::orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
        ]);
    }

    /**
     * Shows an individual mission.
     *
     * @param mixed $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMission(Request $request, $id) {
        $mission = Mission::active()->where('id', $id)->first();

        if (!$mission) {
            abort(404);
        }

        return view('missions.mission', [
            'mission' => $mission,
        ]);
    }
}
