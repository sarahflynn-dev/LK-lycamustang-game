<?php

namespace App\Http\Controllers\Admin\Story;

use App\Http\Controllers\Controller;

abstract class StoryAdminController extends Controller {
    /**
     * Tells the user how a change went and sends them on.
     *
     * @param \App\Services\Service $service
     * @param mixed                 $result
     * @param string                $message
     * @param string|null           $url     where to go afterwards. Goes back if empty.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    protected function respond($service, $result, $message, $url = null) {
        if ($result) {
            flash($message)->success();

            return $url ? redirect()->to($url) : redirect()->back();
        }

        foreach ($service->errors()->getMessages()['error'] as $error) {
            flash(e($error, false))->error();
        }

        return redirect()->back()->withInput();
    }

    /**
     * Gets the rules for an uploaded image.
     *
     * @param bool $isRequired
     *
     * @return array
     */
    protected function imageRules($isRequired = false) {
        return [$isRequired ? 'required' : 'nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:'.config('lorekeeper.story.image_limit')];
    }
}
