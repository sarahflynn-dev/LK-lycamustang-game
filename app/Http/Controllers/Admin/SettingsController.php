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
            'is_active'      => 'nullable|boolean',
            'style'          => ['required', Rule::in(array_keys(SiteStatus::STYLES))],
            'status_message' => 'nullable|string|max:5000',
            'link'           => ['nullable', 'string', 'max:500', 'regex:#^(https?://|/(?!/))\S*$#i'],
        ], [
            'link.regex'          => 'The link needs to start with https:// or, for a page on this site, with a slash.',
        ]);

        // The message is HTML from the editor. It's cleaned here, as it's shown as HTML on every page
        $message = parse(trim($data['status_message'] ?? '')) ?: null;
        $visible = preg_replace('/^[\s\x{a0}]+|[\s\x{a0}]+$/u', '', html_entity_decode(strip_tags($message ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($visible === '') {
            $message = null;
        }
        if (!$message && ($data['is_active'] ?? 0)) {
            return redirect()->back()->withInput()->withErrors(['status_message' => 'Please write a message before showing the site status.']);
        }
        if (mb_strlen($visible) > 500) {
            return redirect()->back()->withInput()->withErrors(['status_message' => 'The message can be up to 500 characters long, not counting formatting.']);
        }
        unset($data['status_message']);
        SiteStatus::current()->fill(['is_active' => $data['is_active'] ?? 0, 'message' => $message] + $data)->save();
        flash('Site status saved.')->success();

        return redirect()->back();
    }
}
