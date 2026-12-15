<?php

namespace App\Http\Controllers\Users;

use App\Facades\Settings;
use App\Http\Controllers\Controller;
use App\Models\Gallery\Gallery;
use App\Models\Gallery\GallerySubmission;
use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangTransfer;
use App\Models\User\User;
use App\Services\BreedingManager;
use App\Services\MustangManager;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MustangController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Mustang Controller
    |--------------------------------------------------------------------------
    |
    | Handles displaying of the user's mustangs and transfers.
    |
    */

    /**
     * Shows the user's mustangs, as a wild herd unless they have a Facility.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        $mustangs = Auth::user()->mustangs()->with('image', 'background.stack.item')->visible()->whereNull('trade_id')->get();

        $gallery = Gallery::find((int) Settings::get('facility_gallery_id'));

        return view(Auth::user()->isWildHerd ? 'home.herd' : 'home.mustangs', [
            'mustangs'        => $mustangs,
            'facilityGallery' => $gallery,
            'facilityChoices' => $gallery ? GallerySubmission::facilityChoices(Auth::user())->orderBy('created_at', 'DESC')->get() : collect(),
        ]);
    }

    /**
     * Shows the user's open Facility: its name and art, and closing it. Without one, the herd page offers to open one.
     *
     * @return \Illuminate\Contracts\Support\Renderable|\Illuminate\Http\RedirectResponse
     */
    public function getFacility() {
        if (Auth::user()->isWildHerd) {
            return redirect()->to('mustangs');
        }

        $gallery = Gallery::find((int) Settings::get('facility_gallery_id'));

        return view('home.facility', [
            'facilityGallery' => $gallery,
            'facilityChoices' => $gallery ? GallerySubmission::facilityChoices(Auth::user())->orderBy('created_at', 'DESC')->get() : collect(),
            'breeding'        => (new BreedingManager)->options(Auth::user()),
            'breedingGroups'  => BreedingManager::groups(),
        ]);
    }

    /**
     * Breeds one of the user's stallions with one of their mares, at their Facility.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postBreed(Request $request, BreedingManager $service) {
        $data = $request->validate([
            'sire_id'            => 'required|integer',
            'dam_id'             => 'required|integer',
            'items'              => 'nullable|array|max:2',
            'items.*.stack_id'   => 'nullable|integer',
            'items.*.gene'       => 'nullable|string|max:60',
        ]);

        if ($genos = $service->breed($data, Auth::user())) {
            $links = $genos->map(fn ($geno) => '<a href="'.$geno->url.'">'.e($geno->phenotype ?: 'Geno').'</a>')->implode(', ');
            flash(($genos->count() > 1 ? $genos->count().' Genos were born: ' : 'A Geno was born: ').$links)->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }

            return redirect()->to('mustangs/facility')->withInput();
        }

        return redirect()->to('mustangs/facility');
    }

    /**
     * Shows the user's Genos.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getGenos() {
        $slots = Auth::user()->genos()->with('image')->get();

        return view('home.genos', [
            'slots' => $slots,
        ]);
    }

    /**
     * Shows the Submit Import page, where users start a design approval for one of their Genos.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getNewImport() {
        return view('home.imports_new', [
            'genos'     => Auth::user()->genos()->with(['image', 'designUpdate' => function ($query) {
                $query->active()->latest('id');
            }])->get(),
            'queueOpen' => Settings::get('is_genos_open'),
        ]);
    }

    /**
     * Names the user's wild herd.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postHerdName(Request $request, UserService $service) {
        $data = $request->validate(['herd_name' => 'nullable|string|max:50']);

        if ($service->updateHerdName($data['herd_name'] ?? null, Auth::user())) {
            flash('Herd name saved.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->to('mustangs');
    }

    /**
     * Opens or closes the user's Facility.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postFacility(Request $request, UserService $service) {
        $data = $request->validate(['open' => 'required|boolean', 'facility_name' => 'nullable|string|max:50', 'facility_submission_id' => 'nullable|integer']);

        if ($service->updateFacility((bool) $data['open'], Auth::user(), $data)) {
            flash($data['open'] ? 'Your Facility is open.' : 'Your Facility is closed, and your herd is back.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }

            return redirect()->back()->withInput();
        }

        return redirect()->to($data['open'] ? 'mustangs/facility' : 'mustangs');
    }

    /**
     * Renames the user's open Facility, or links different art to it.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postFacilityDetails(Request $request, UserService $service) {
        $data = $request->validate(['facility_name' => 'nullable|string|max:50', 'facility_submission_id' => 'nullable|integer']);

        if ($service->updateFacilityDetails($data, Auth::user())) {
            flash('Your Facility has been updated.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }

            return redirect()->to('mustangs/facility')->withInput();
        }

        return redirect()->to('mustangs/facility');
    }

    /**
     * Sets the mustang the user features on their profile (Selected Character extension).
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postSelectMustang(Request $request, MustangManager $service) {
        if ($service->selectMustang($request->only(['mustang_id']), Auth::user())) {
            flash($request->get('mustang_id') ? 'Featured mustang chosen.' : 'Featured mustang removed.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Sorts the user's mustangs.
     *
     * @param App\Services\MustangManager $service
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postSortMustangs(Request $request, MustangManager $service) {
        if ($service->sortMustangs($request->only(['sort']), Auth::user())) {
            flash('Mustangs sorted successfully.')->success();

            return redirect()->back();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Shows the user's transfers.
     *
     * @param string $type
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getTransfers($type = 'incoming') {
        $transfers = MustangTransfer::with('sender.rank')->with('recipient.rank')->with('mustang.image');
        $user = Auth::user();

        switch ($type) {
            case 'incoming':
                $transfers->where('recipient_id', $user->id)->active();
                break;
            case 'outgoing':
                $transfers->where('sender_id', $user->id)->active();
                break;
            case 'completed':
                $transfers->where(function ($query) use ($user) {
                    $query->where('recipient_id', $user->id)->orWhere('sender_id', $user->id);
                })->completed();
                break;
        }

        return view('home.mustang_transfers', [
            'transfers'      => $transfers->orderBy('id', 'DESC')->paginate(20),
            'transfersQueue' => Settings::get('open_transfers_queue'),
        ]);
    }

    /**
     * Transfers one of the user's own mustangs.
     *
     * @param App\Services\MustangManager $service
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postHandleTransfer(Request $request, MustangManager $service, $id) {
        if (!Auth::check()) {
            abort(404);
        }

        $action = $request->get('action');

        if ($action == 'Cancel' && $service->cancelTransfer(['transfer_id' => $id], Auth::user())) {
            flash('Transfer cancelled.')->success();
        } elseif ($service->processTransfer($request->only(['action']) + ['transfer_id' => $id], Auth::user())) {
            if (strtolower($action) == 'approve') {
                flash('Transfer '.strtolower($action).'d.')->success();
            } else {
                flash('Transfer '.strtolower($action).'ed.')->success();
            }
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }
}
