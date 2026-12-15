<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Genetics;
use App\Http\Controllers\Controller;
use App\Models\Sighting\Sighting;
use App\Services\SightingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class SightingController extends Controller {
    /**
     * Shows the sightings at one stage.
     *
     * @param string $status
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex($status = 'pool') {
        if (!isset(Sighting::$statuses[$status])) {
            abort(404);
        }

        return view('admin.sightings.index', [
            'status'    => $status,
            'sightings' => Sighting::with('user', 'mustang')->where('status', $status)->orderByDesc('id')->paginate(20),
            'counts'    => Sighting::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    /**
     * Shows the form for adding a sighting.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCreate() {
        return view('admin.sightings.create_edit', ['sighting' => new Sighting(['breed' => config('lorekeeper.genetics.breed')])] + $this->formOptions());
    }

    /**
     * Shows the form for editing a sighting.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEdit($id) {
        $sighting = Sighting::findOrFail($id);
        if ($sighting->status == 'claimed') {
            abort(404);
        }

        return view('admin.sightings.create_edit', ['sighting' => $sighting] + $this->formOptions());
    }

    /**
     * Adds or edits a sighting.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCreateEdit(Request $request, SightingService $service, $id = null) {
        $data = $request->validate([
            'name'         => 'required|string|max:100',
            'rarity'       => ['required', Rule::in(array_keys(config('lorekeeper.sightings.rarities')))],
            'description'  => 'nullable|string|max:5000',
            'breed'        => 'required|string|max:100',
            'sex'          => ['required', Rule::in(config('lorekeeper.sightings.sexes'))],
            'temperament'  => ['required', Rule::in(config('lorekeeper.sightings.temperaments'))],
            'genotype'     => 'required|string|max:500',
            'phenotype'    => 'nullable|string|max:500',
            'anomaly'      => ['nullable', Rule::in(array_keys(config('lorekeeper.genetics.anomalies')))],
            'image'        => 'nullable|mimes:jpeg,jpg,gif,png,webp|max:2048',
            'remove_image' => 'nullable',
        ]);

        // An empty phenotype gets filled in from the genotype, so that has to be one we can read
        if (empty($data['phenotype']) && $errors = Genetics::read($data['genotype'])['errors']) {
            return redirect()->back()->withInput()->withErrors(['genotype' => $errors]);
        }

        $sighting = $id ? Sighting::findOrFail($id) : null;
        if ($sighting = $id ? $service->updateSighting($sighting, $data, Auth::user()) : $service->createSighting($data, Auth::user())) {
            flash('Sighting '.($id ? 'updated' : 'added to the pool').' successfully.')->success();

            return redirect()->to('admin/sightings/'.$sighting->fresh()->status);
        }

        return $this->backWithErrors($service);
    }

    /**
     * Deletes a sighting.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDelete(SightingService $service, $id) {
        if ($service->deleteSighting(Sighting::findOrFail($id), Auth::user())) {
            flash('Sighting deleted successfully.')->success();

            return redirect()->back();
        }

        return $this->backWithErrors($service);
    }

    /**
     * Releases one sighting, or this week's number at random.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postRelease(SightingService $service, $id = null) {
        $count = $service->releaseSightings(null, $id);
        if ($count) {
            $service->logAdminAction(Auth::user(), 'Released Sightings', 'Released '.$count.' from the pool');
            flash($count.' '.($count == 1 ? 'mustang' : 'mustangs').' released into the feed.')->success();
        } else {
            flash('Nothing was released. Check that the pool has mustangs in it, and that the weekly number in Site Settings is above 0.')->error();
        }

        return redirect()->back();
    }

    /**
     * Gives a caught mustang to the player who caught it.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postHandOver(SightingService $service, $id) {
        if ($mustang = $service->handOver(Sighting::findOrFail($id), Auth::user())) {
            flash('Handed over successfully. <a href="'.$mustang->url.'">View the Geno</a>.')->success();

            return redirect()->back();
        }

        return $this->backWithErrors($service);
    }

    /**
     * Takes a caught mustang back and returns it to the feed.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postReturn(SightingService $service, $id) {
        if ($service->returnToFeed(Sighting::findOrFail($id), Auth::user())) {
            flash('The mustang is back in the feed.')->success();

            return redirect()->back();
        }

        return $this->backWithErrors($service);
    }

    /**
     * Gets the options for the form's dropdowns.
     *
     * @return array
     */
    private function formOptions() {
        $sexes = config('lorekeeper.sightings.sexes');
        $temperaments = config('lorekeeper.sightings.temperaments');

        return [
            'rarities'     => array_map(fn ($rarity) => $rarity['name'].' ('.$rarity['rolls'].' '.($rarity['rolls'] == 1 ? 'choice' : 'choices').')', config('lorekeeper.sightings.rarities')),
            'sexes'        => array_combine($sexes, $sexes),
            'temperaments' => array_combine($temperaments, $temperaments),
            'anomalies'    => ['' => 'None'] + array_combine($anomalies = array_keys(config('lorekeeper.genetics.anomalies')), $anomalies),
        ];
    }

    /**
     * Returns to the previous page, showing the service's errors.
     *
     * @param SightingService $service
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
