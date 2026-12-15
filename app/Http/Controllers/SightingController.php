<?php

namespace App\Http\Controllers;

use App\Models\Sighting\Sighting;
use App\Models\Sighting\SightingAttempt;
use App\Services\SightingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SightingController extends Controller {
    /**
     * Shows the feed of wild mustangs.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex(SightingService $service) {
        return view('sightings.index', [
            'sightings' => Sighting::feed()->paginate(12),
            'catches'   => Sighting::where('status', 'caught')->where('user_id', Auth::user()->id)->orderBy('caught_at')->get(),
            'attempt'   => $service->getActiveAttempt(Auth::user()),
        ]);
    }

    /**
     * Shows a wild mustang, along with the user's chase if they're on one.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getSighting(SightingService $service, $id) {
        $user = Auth::user();
        $sighting = Sighting::with('user', 'mustang')->findOrFail($id);
        if ($sighting->status == 'pool' && !$user->hasPower('manage_mustangs')) {
            abort(404);
        }

        $attempt = $service->getActiveAttempt($user);

        return view('sightings.sighting', [
            'sighting'     => $sighting,
            'attempt'      => $attempt && $attempt->sighting_id == $sighting->id ? $attempt : null,
            'otherAttempt' => $attempt && $attempt->sighting_id != $sighting->id ? $attempt : null,
            'cooldown'     => $service->getCooldown($user),
            'wasLost'      => SightingAttempt::where('user_id', $user->id)->where('sighting_id', $sighting->id)->where('status', 'lost')->exists(),
        ]);
    }

    /**
     * Starts a chase.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postStart(SightingService $service, $id) {
        if (!$service->startChase(Sighting::findOrFail($id), Auth::user())) {
            $this->flashErrors($service);
        }

        return redirect()->to('sightings/'.$id);
    }

    /**
     * Makes a choice in a chase.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postChoose(Request $request, SightingService $service, $id) {
        $data = $request->validate(['choice' => 'required|in:0,1', 'step' => 'required|integer|min:0']);

        $result = $service->makeChoice(Sighting::findOrFail($id), Auth::user(), $data['step']);
        if ($result) {
            $level = ['pass' => 'success', 'caught' => 'success', 'fail' => 'danger', 'lost' => 'warning'][$result];
            $message = $result == 'caught' && Auth::user()->isWildHerd ? 'caught_herd' : $result;
            flash(config('lorekeeper.sightings.messages.'.$message), $level);
        } else {
            $this->flashErrors($service);
        }

        return redirect()->to('sightings/'.$id);
    }

    /**
     * Calls off a chase.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postGiveUp(SightingService $service, $id) {
        if ($service->giveUp(Sighting::findOrFail($id), Auth::user())) {
            flash(config('lorekeeper.sightings.messages.give_up'));
        }

        return redirect()->to('sightings/'.$id);
    }

    /**
     * Shows the service's errors to the user.
     *
     * @param SightingService $service
     */
    private function flashErrors($service) {
        foreach ($service->errors()->getMessages()['error'] as $error) {
            flash($error)->error();
        }
    }
}
