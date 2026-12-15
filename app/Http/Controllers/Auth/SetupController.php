<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\UserService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SetupController extends Controller {
    /**
     * Creates the site's first account, which has the admin rank, and logs it in.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postSetup(Request $request, UserService $service) {
        if (!UserService::canSetupInBrowser()) {
            abort(404);
        }

        $data = $request->validate([
            'name'     => 'required|string|min:3|max:25|regex:/\A[a-zA-Z0-9_]+\z/',
            'email'    => 'required|string|email|max:255',
            'password' => 'required|string|min:8|confirmed',
            'dob'      => 'required|date_format:Y-m-d|before_or_equal:-13 years',
        ], [
            'name.regex'          => 'The username may only contain letters, numbers and underscores.',
            'dob.before_or_equal' => 'You must be 13 or older to use this site.',
        ], [
            'name' => 'username',
            'dob'  => 'date of birth',
        ]);

        $user = DB::transaction(function () use ($data, $service) {
            $user = $service->createUser($data + ['rank_id' => $service->getAdminRank()->id]);
            // Nobody could confirm this address yet, and the owner has access to the site's files anyway.
            $user->email_verified_at = Carbon::now();
            $user->save();

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        flash('Welcome! Your admin account is ready.')->success();

        return redirect()->to('admin');
    }
}
