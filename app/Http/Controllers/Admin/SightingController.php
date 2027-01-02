<?php

namespace App\Http\Controllers\Admin;

use App\Facades\Settings;
use App\Helpers\Game;
use App\Helpers\Genetics;
use App\Http\Controllers\Controller;
use App\Models\Gallery\Gallery;
use App\Models\Rarity;
use App\Models\Sighting\Sighting;
use App\Models\Sighting\SightingClaim;
use App\Services\SightingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
            'sightings' => Sighting::with('rarity', 'user', 'mustang', 'pendingClaim.submission')->where('status', $status)->orderByDesc('id')->paginate(20),
            'counts'    => Sighting::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'pending'   => SightingClaim::where('status', 'pending')->count(),
            'galleryId' => (int) Settings::get('sighting_gallery_id'),
            'galleries' => [0 => 'None (sightings can\'t be claimed)'] + Gallery::sort()->pluck('name', 'id')->all(),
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
            'rarity_id'    => 'required|exists:rarities,id',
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
     * Chooses the gallery whose pieces users link to claim a caught sighting.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postGallery(Request $request) {
        $data = $request->validate([
            'sighting_gallery_id' => ['required', 'integer', Rule::when((int) $request->input('sighting_gallery_id') !== 0, [Rule::exists('galleries', 'id')])],
        ]);
        if (!(int) Settings::get('sighting_gallery_id') && (int) $data['sighting_gallery_id']) {
            // Nobody could claim until now, so everyone who caught a mustang gets the full time
            Sighting::where('status', 'caught')->update(['claim_by' => now()->addDays(Game::setting('sighting_claim_days')), 'warned_at' => null]);
        }
        DB::table('site_settings')->where('key', 'sighting_gallery_id')->update(['value' => (int) $data['sighting_gallery_id']]);
        flash('Claim art gallery saved.')->success();

        return redirect()->back();
    }

    /**
     * Approves a claim, turning the caught mustang into a Geno for the player.
     *
     * @param int $id the claim's id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postApproveClaim(SightingService $service, $id) {
        if ($mustang = $service->approveClaim(SightingClaim::findOrFail($id), Auth::user())) {
            flash('Claim approved. <a href="'.$mustang->url.'">View the Geno</a>.')->success();

            return redirect()->back();
        }

        return $this->backWithErrors($service);
    }

    /**
     * Rejects a claim, so the player can link a different piece.
     *
     * @param int $id the claim's id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postRejectClaim(Request $request, SightingService $service, $id) {
        $data = $request->validate(['staff_comments' => 'nullable|string|max:500']);
        if ($service->rejectClaim(SightingClaim::findOrFail($id), $data['staff_comments'] ?? null, Auth::user())) {
            flash('Claim rejected. The player can link a different piece.')->success();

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
            'rarities'     => Rarity::orderBy('sort')->get()->mapWithKeys(fn ($rarity) => [$rarity->id => $rarity->name.' ('.$rarity->sighting_choices.' '.($rarity->sighting_choices == 1 ? 'choice' : 'choices').')'])->all(),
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
