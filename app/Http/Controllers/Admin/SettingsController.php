<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SettingsController extends Controller {
    /**
     * Shows the settings index.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        return view('admin.settings.settings', [
            'settings' => DB::table('site_settings')->orderBy('key')->paginate(20),
        ]);
    }

    /**
     * Edits a setting.
     *
     * @param string $key
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEditSetting(Request $request, $key) {
        if (DB::table('site_settings')->where('key', $key)->update(['value' => $request->get('value')])) {
            flash('Setting updated successfully.')->success();
        } else {
            flash('Invalid setting selected.')->success();
        }

        return redirect()->back();
    }

    /**
     * Updates the status banner shown under the nav bar.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postSiteStatus(Request $request) {
        $data = $request->validate([
            'is_active' => 'nullable|boolean',
            'style'     => ['required', Rule::in(array_keys(SiteStatus::STYLES))],
            'message'   => 'nullable|required_if:is_active,1|string|max:500',
            'link'      => ['nullable', 'string', 'max:500', 'regex:#^(https?://|/(?!/))\S*$#i'],
        ], [
            'message.required_if' => 'Please write a message before showing the site status.',
            'link.regex'          => 'The link needs to start with https:// or, for a page on this site, with a slash.',
        ]);

        SiteStatus::current()->fill(['is_active' => $data['is_active'] ?? 0] + $data)->save();
        flash('Site status saved.')->success();

        return redirect()->back();
    }
}
