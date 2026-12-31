<?php

namespace App\Http\Controllers\Admin\Data;

use App\Http\Controllers\Controller;
use App\Models\Horse\HorseState;
use App\Models\Patrol\Patrol;
use App\Models\Patrol\PatrolEvent;
use App\Models\WorldExpansion\Location;
use App\Models\Xp\Level;
use App\Services\PatrolService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PatrolController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Admin / Patrol Controller
    |--------------------------------------------------------------------------
    |
    | Handles where Trail Patrols can go, and what can happen on them.
    |
    */

    /**
     * Shows the patrols and events.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        return view('admin.patrols.index', [
            'patrols' => Patrol::with('location')->orderBy('minutes')->orderBy('name')->get(),
            'events'  => PatrolEvent::with('patrol')->orderBy('name')->get(),
        ]);
    }

    /**
     * Shows the form for a patrol.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getPatrol($id = null) {
        return view('admin.patrols.patrol', [
            'patrol'    => $id ? Patrol::findOrFail($id) : new Patrol(['minutes' => 60, 'energy' => 20, 'difficulty' => 0, 'event_chance' => 50, 'is_active' => true]),
            'locations' => Location::orderBy('name')->pluck('name', 'id'),
            'stats'     => HorseState::STATS,
            'choices'   => Level::rewardChoices(),
        ]);
    }

    /**
     * Saves a patrol.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postPatrol(Request $request, PatrolService $service, $id = null) {
        $data = $request->validate([
            'name'         => 'required|string|max:100',
            'location_id'  => 'nullable|integer',
            'description'  => 'nullable|string|max:5000',
            'minutes'      => 'required|integer|between:1,43200',
            'energy'       => 'required|integer|between:0,1000',
            'stat'         => ['nullable', Rule::in(array_keys(HorseState::STATS))],
            'difficulty'   => 'nullable|integer|between:0,150',
            'event_chance' => 'required|integer|between:0,100',
            'rewards'      => 'nullable|array',
            'fail_rewards' => 'nullable|array',
            'is_active'    => 'nullable|boolean',
        ]);
        if ($patrol = $service->savePatrol($id ? Patrol::findOrFail($id) : new Patrol, $data, Auth::user())) {
            flash('Patrol saved.')->success();

            return redirect()->to('admin/data/patrols/edit/'.$patrol->id);
        }

        return $this->backWithErrors($service);
    }

    /**
     * Deletes a patrol.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDeletePatrol(PatrolService $service, $id) {
        if ($service->deletePatrol(Patrol::findOrFail($id), Auth::user())) {
            flash('Patrol deleted.')->success();

            return redirect()->to('admin/data/patrols');
        }

        return $this->backWithErrors($service);
    }

    /**
     * Shows the form for an event.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEvent($id = null) {
        return view('admin.patrols.event', [
            'event'   => $id ? PatrolEvent::findOrFail($id) : new PatrolEvent(['is_active' => true, 'choices' => []]),
            'patrols' => Patrol::orderBy('name')->pluck('name', 'id'),
            'stats'   => HorseState::STATS,
            'choices' => Level::rewardChoices(),
        ]);
    }

    /**
     * Saves an event.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEvent(Request $request, PatrolService $service, $id = null) {
        $data = $request->validate([
            'name'                   => 'required|string|max:100',
            'patrol_id'              => 'nullable|exists:patrols,id',
            'text'                   => 'required|string|max:5000',
            'is_active'              => 'nullable|boolean',
            'choices'                => 'required|array',
            'choices.*.name'         => 'nullable|string|max:150',
            'choices.*.stat'         => ['nullable', Rule::in(array_keys(HorseState::STATS))],
            'choices.*.difficulty'   => 'nullable|integer|between:0,150',
            'choices.*.pass_text'    => 'nullable|string|max:3000',
            'choices.*.fail_text'    => 'nullable|string|max:3000',
            'choices.*.pass_rewards' => 'nullable|array',
            'choices.*.fail_rewards' => 'nullable|array',
        ]);
        if ($event = $service->saveEvent($id ? PatrolEvent::findOrFail($id) : new PatrolEvent, $data, Auth::user())) {
            flash('Event saved.')->success();

            return redirect()->to('admin/data/patrols/events/edit/'.$event->id);
        }

        return $this->backWithErrors($service);
    }

    /**
     * Deletes an event.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDeleteEvent(PatrolService $service, $id) {
        $service->deleteEvent(PatrolEvent::findOrFail($id), Auth::user());
        flash('Event deleted.')->success();

        return redirect()->to('admin/data/patrols');
    }

    /**
     * Goes back to the form with what went wrong.
     *
     * @param PatrolService $service
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    private function backWithErrors($service) {
        foreach ($service->errors()->getMessages()['error'] as $error) {
            flash($error)->error();
        }

        return redirect()->back()->withInput();
    }
}
