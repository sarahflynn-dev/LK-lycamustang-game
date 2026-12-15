<?php

namespace App\Http\Controllers;

use App\Models\Daily\Daily;
use App\Models\Daily\DailyTimer;
use App\Services\DailyManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DailyController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Daily Controller (Dailies extension by Cylunny)
    |--------------------------------------------------------------------------
    |
    | Handles viewing the dailies and collecting them.
    |
    */

    /**
     * Shows the dailies index.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        return view('dailies.index', [
            'dailies' => Daily::visible(Auth::user())->orderBy('sort', 'DESC')->get(),
        ]);
    }

    /**
     * Shows a daily.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getDaily(DailyManager $service, $id) {
        $daily = Daily::visible(Auth::user())->with('rewards', 'wheel', 'currency')->findOrFail($id);
        $timer = Auth::check() ? DailyTimer::where('daily_id', $daily->id)->where('user_id', Auth::user()->id)->first() : null;
        $cooldown = $service->getDailyCooldown($daily, $timer);
        $finished = $service->isFinished($daily, $timer);

        return view('dailies.daily', [
            'daily'     => $daily,
            'dailies'   => Daily::visible(Auth::user())->orderBy('sort', 'DESC')->get(),
            'timer'     => $timer,
            'cooldown'  => $cooldown,
            'finished'  => $finished,
            'canAfford' => Auth::check() ? $daily->canAfford(Auth::user()) : false,
            'canRoll'   => Auth::check() && !$cooldown && !$finished && $daily->is_active && $daily->canAfford(Auth::user()),
        ]);
    }

    /**
     * Collects a daily. Wheels ask for JSON and get back the segment to stop on.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     */
    public function postRoll(Request $request, DailyManager $service, $id) {
        $daily = Daily::where('is_active', 1)->with('wheel', 'currency', 'rewards')->findOrFail($id);
        $result = $service->rollDaily($daily, Auth::user());

        if (!$result) {
            $errors = $service->errors()->getMessages()['error'];
            if ($request->expectsJson()) {
                return response()->json(['error' => implode(' ', $errors)], 422);
            }
            foreach ($errors as $error) {
                flash($error)->error();
            }

            return redirect()->back();
        }

        $received = 0;
        foreach ($result['assets'] as $assets) {
            foreach ($assets as $reward) {
                $received++;
                flash('You received '.$reward['quantity'].'× '.e($reward['asset']->name).'!')->success();
            }
        }
        if (!$received) {
            flash('You received nothing this time. Better luck next time!')->info();
        }

        if ($request->expectsJson()) {
            return response()->json(['segment' => $result['segment']]);
        }

        return redirect()->back();
    }
}
