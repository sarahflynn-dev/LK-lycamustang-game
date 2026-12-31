<?php

namespace App\Http\Controllers\Admin\Data;

use App\Facades\Settings;
use App\Http\Controllers\Controller;
use App\Models\Gallery\Gallery;
use App\Models\Item\Item;
use App\Models\Mustang\GenoPreset;
use App\Models\Rarity;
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
            'items'      => Item::orderBy('name')->pluck('name', 'id'),
            'rarities'   => Rarity::orderBy('sort')->pluck('name', 'id'),
            'presets'    => GenoPreset::orderBy('name')->pluck('name', 'id'),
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

    /**
     * Chooses the item that imports cost, and what they can be.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postImports(Request $request) {
        $data = $request->validate([
            'certificate_item_id' => 'nullable|exists:items,id',
            'import_rarity_id'    => 'nullable|exists:rarities,id',
            'import_preset_id'    => 'nullable|exists:geno_presets,id',
        ]);
        foreach (['certificate_item_id', 'import_rarity_id', 'import_preset_id'] as $key) {
            DB::table('site_settings')->where('key', $key)->update(['value' => (int) ($data[$key] ?? 0)]);
        }
        flash('Import settings saved.')->success();

        return redirect()->back();
    }
}
