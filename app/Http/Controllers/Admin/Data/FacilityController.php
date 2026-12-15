<?php

namespace App\Http\Controllers\Admin\Data;

use App\Facades\Settings;
use App\Http\Controllers\Controller;
use App\Models\Gallery\Gallery;
use App\Models\User\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FacilityController extends Controller {
    /**
     * Shows the Facilities gallery setting and the list of open Facilities.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        return view('admin.facilities.index', [
            'galleryId'  => (int) Settings::get('facility_gallery_id'),
            'galleries'  => [0 => 'None (Facilities can\'t be opened)'] + Gallery::sort()->pluck('name', 'id')->all(),
            'facilities' => User::whereHas('settings', function ($query) {
                $query->where('has_facility', 1);
            })->with('settings')->get()->sortByDesc(fn ($user) => $user->settings->facility_opened_at),
        ]);
    }

    /**
     * Chooses the gallery whose pieces users link to open a Facility.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postGallery(Request $request) {
        $data = $request->validate([
            'facility_gallery_id' => ['required', 'integer', Rule::when((int) $request->input('facility_gallery_id') !== 0, [Rule::exists('galleries', 'id')])],
        ]);
        DB::table('site_settings')->where('key', 'facility_gallery_id')->update(['value' => (int) $data['facility_gallery_id']]);
        flash('Facilities gallery saved.')->success();

        return redirect()->back();
    }
}
