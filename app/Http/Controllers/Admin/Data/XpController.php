<?php

namespace App\Http\Controllers\Admin\Data;

use App\Http\Controllers\Controller;
use App\Models\Facility\FacilityLevel;
use App\Models\Xp\Level;
use App\Models\Xp\XpField;
use App\Services\FacilityLevelService;
use App\Services\XpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class XpController extends Controller {
    /**
     * Shows the XP values and levels, in one form.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        return view('admin.xp.index', [
            'fields'  => XpField::form(),
            'levels'  => Level::orderBy('xp')->get(),
            'choices' => Level::rewardChoices(),
        ]);
    }

    /**
     * Saves the XP values and levels.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postIndex(Request $request, XpService $service) {
        if ($service->updateXp($request->only(['fields', 'levels', 'complete']), Auth::user())) {
            flash('XP and levels saved successfully.')->success();

            return redirect()->to('admin/data/xp');
        }
        foreach ($service->errors()->getMessages()['error'] as $error) {
            flash($error)->error();
        }

        return redirect()->to('admin/data/xp')->withInput();
    }

    /**
     * Shows the levels a Facility can reach.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getFacilityLevels() {
        return view('admin.xp.facility', [
            'levels'  => FacilityLevel::orderBy('xp')->get(),
            'choices' => Level::rewardChoices(),
        ]);
    }

    /**
     * Saves the levels a Facility can reach.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postFacilityLevels(Request $request, FacilityLevelService $service) {
        if ($service->updateLevels($request->only(['levels', 'complete']), Auth::user())) {
            flash('Facility levels saved successfully.')->success();

            return redirect()->to('admin/data/facility-levels');
        }
        foreach ($service->errors()->getMessages()['error'] as $error) {
            flash($error)->error();
        }

        return redirect()->to('admin/data/facility-levels')->withInput();
    }
}
