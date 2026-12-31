<?php

namespace App\Http\Controllers;

use App\Helpers\Game;
use App\Models\Patrol\Patrol;
use App\Models\Patrol\PatrolRun;
use App\Services\PatrolManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PatrolController extends Controller {
    /**
     * Shows the user's patrols, and where they can send the next one.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex(PatrolManager $service) {
        $runs = PatrolRun::where('user_id', Auth::user()->id)->with('patrol', 'event', 'item');

        return view('patrols.index', [
            'patrols' => Patrol::active()->with('location')->orderBy('minutes')->orderBy('name')->get(),
            'runs'    => (clone $runs)->whereNull('finished_at')->orderBy('ends_at')->get(),
            'recent'  => (clone $runs)->whereNotNull('finished_at')->latest('finished_at')->latest('id')->limit(5)->get(),
            'limit'   => Game::setting('patrol_limit'),
            'service' => $service,
        ]);
    }

    /**
     * Shows the form for sending a patrol out.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getPatrol(PatrolManager $service, $id) {
        return view('patrols.patrol', [
            'patrol'     => Patrol::active()->with('location')->findOrFail($id),
            'isFull'     => PatrolRun::where('user_id', Auth::user()->id)->whereNull('finished_at')->count() >= Game::setting('patrol_limit'),
            'groupBonus' => Game::setting('patrol_group_bonus'),
        ] + $service->options(Auth::user()));
    }

    /**
     * Sends a patrol out.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postSend(Request $request, PatrolManager $service, $id) {
        $data = $request->validate(['mustang_ids' => 'required|array', 'character_ids' => 'nullable|array', 'item_id' => 'nullable|integer']);
        $patrol = Patrol::findOrFail($id);

        if ($service->send($patrol, $data, Auth::user())) {
            flash('Your patrol is on its way to '.e($patrol->name).'.')->success();

            return redirect()->to('patrols');
        }
        foreach ($service->errors()->getMessages()['error'] as $error) {
            flash($error)->error();
        }

        return redirect()->to($patrol->is_active ? 'patrols/'.$patrol->id : 'patrols')->withInput();
    }

    /**
     * Finishes a patrol that's back.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postFinish(Request $request, PatrolManager $service, $id) {
        $data = $request->validate(['choice' => 'nullable|integer|min:0']);

        if ($run = $service->finish($id, isset($data['choice']) ? (int) $data['choice'] : null, Auth::user())) {
            flash('Your patrol is back from '.e($run->patrol->name).'. '.($run->result['rewards'] ? 'They found '.$run->result['rewards'].'.' : 'They didn\'t find anything this time.'))->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->to('patrols');
    }
}
