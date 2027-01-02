<?php

namespace App\Http\Controllers\Users;

use App\Facades\Settings;
use App\Http\Controllers\Controller;
use App\Models\ArtRequest;
use App\Models\Gallery\Gallery;
use App\Models\Gallery\GallerySubmission;
use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangTransfer;
use App\Models\User\User;
use App\Services\ArtRequestService;
use App\Services\BreedingManager;
use App\Services\FacilityLevelService;
use App\Services\HorseManager;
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
     * Shows the user's horses: their care, training and order. An open Facility adds breeding and its details as tabs.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex(Request $request, HorseManager $horses) {
        $user = Auth::user();
        $isOpen = !$user->isWildHerd;
        if ($isOpen) {
            // Pays for any level the Facility reached some other way, such as by a horse being traded in
            try {
                (new FacilityLevelService)->giveRewards($user);
            } catch (\Exception $e) {
                report($e);
            }
        }

        $mustangs = $user->mustangs()->groupHorse(false)->with('image', 'category', 'background.stack.item')->visible()->whereNull('trade_id')->get();
        $gallery = Gallery::find((int) Settings::get('facility_gallery_id'));
        $tabs = $isOpen ? ['herd', 'breeding', 'facility'] : ['herd', 'facility'];

        return view('home.herd', [
            'mustangs'        => $mustangs,
            'herd'            => $horses->herd($mustangs, $user),
            'isOpen'          => $isOpen,
            'tab'             => in_array($request->input('tab'), $tabs, true) ? $request->input('tab') : 'herd',
            'facilityGallery' => $gallery,
            'facilityChoices' => $gallery ? GallerySubmission::facilityChoices($user)->orderBy('created_at', 'DESC')->get() : collect(),
            'facilityRequest' => ArtRequest::where('type', 'facility')->where('user_id', $user->id)->with('submission')->latest('id')->first(),
        ] + ($isOpen ? [
            'progress'       => FacilityLevelService::progress($user),
            'breeding'       => (new BreedingManager)->options($user),
            'breedingGroups' => BreedingManager::groups(),
        ] : []));
    }

    /**
     * Cares for one of the user's horses.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function postCare(Request $request, HorseManager $service, $id) {
        $data = $request->validate(['action' => 'required|string', 'item_id' => 'nullable|integer']);

        return $this->horseResult($request, $service, $id, $service->care($id, $data['action'], $data['item_id'] ?? null, Auth::user()));
    }

    /**
     * Trains one of the user's horses.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function postTrain(Request $request, HorseManager $service, $id) {
        $data = $request->validate(['stat' => 'required|string']);

        return $this->horseResult($request, $service, $id, $service->train($id, $data['stat'], Auth::user()));
    }

    /**
     * Draws an example of the foals a pair could have. Nothing is saved.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getOffspring(Request $request, BreedingManager $service) {
        $foals = $service->sample($request->only(['sire_id', 'dam_id', 'items']), Auth::user());

        return response()->json($foals ? ['foals' => $foals] : ['error' => $service->errors()->first()]);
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
            'group_item_id'      => 'nullable|integer',
            'items'              => 'nullable|array|max:2',
            'items.*.stack_id'   => 'nullable|integer',
            'items.*.gene'       => 'nullable|string|max:60',
        ]);

        if ($genos = $service->breed($data, Auth::user())) {
            if ($genos->isEmpty()) {
                flash('Your breeding has failed due to LWS (Lethal White Syndrome).'.($service->usedItems ? ' Your items have been consumed.' : ''))->error();

                return redirect()->to('mustangs?tab=breeding');
            }
            $links = $genos->map(fn ($geno) => '<a href="'.$geno->url.'">'.e($geno->phenotype ?: 'Geno').'</a>')->implode(', ');
            flash(($genos->count() > 1 ? $genos->count().' Genos were born: ' : 'A Geno was born: ').$links)->success();
            if ($service->lost) {
                flash(($service->lost > 1 ? $service->lost.' foals were' : 'One foal was').' lost to LWS (Lethal White Syndrome).')->warning();
            }
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }

            return redirect()->to('mustangs?tab=breeding')->withInput();
        }

        return redirect()->to('mustangs?tab=breeding');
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
     * Shows the user's Genos that can still be edited, with links to change each one with items.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getGenoStudio() {
        return view('home.geno_studio', [
            'genos' => Auth::user()->genos()->where('is_visible', 1)->with('image')->get()->filter(fn ($geno) => $geno->genoEditsLeft > 0),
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
     * Asks staff to open the user's Facility, or closes it.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postFacility(Request $request, UserService $service, ArtRequestService $requests) {
        $data = $request->validate(['open' => 'required|boolean', 'facility_name' => 'nullable|string|max:50', 'facility_submission_id' => 'nullable|integer']);

        if ($data['open']) {
            $service = $requests;
            $isDone = $requests->requestFacility($data, Auth::user());
        } else {
            $isDone = $service->updateFacility(false, Auth::user());
        }
        if ($isDone) {
            flash($data['open'] ? 'Your Facility has been sent to staff. It opens once they approve your art.' : 'Your Facility is closed. All your mustangs are still in your herd.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }

            return redirect()->to('mustangs?tab=facility')->withInput();
        }

        return redirect()->to($data['open'] ? 'mustangs?tab=facility' : 'mustangs');
    }

    /**
     * Takes back a Facility that staff haven't answered yet.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCancelFacility(ArtRequestService $service, $id) {
        if ($service->cancel($id, Auth::user())) {
            flash('Your Facility request has been taken back.')->success();
        } else {
            flash('That request has already been answered.')->error();
        }

        return redirect()->to('mustangs?tab=facility');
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

            return redirect()->to('mustangs?tab=facility')->withInput();
        }

        return redirect()->to('mustangs?tab=facility');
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

    /**
     * Shows what caring for or training a horse did: its new card, or the whole page without JavaScript.
     *
     * @param Request      $request
     * @param HorseManager $service
     * @param int          $id
     * @param bool|string  $message
     *
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    private function horseResult($request, $service, $id, $message) {
        $error = $message === false ? $service->errors()->first() : null;
        if (!$request->ajax()) {
            $error ? flash($error)->error() : flash($message)->success();

            return redirect()->to('mustangs#horse-'.(int) $id);
        }
        $mustangs = Mustang::ownHorses(Auth::user())->where('id', $id)->with('image', 'category', 'background.stack.item')->get();

        return response()->json([
            'error'   => $error,
            'message' => $message ?: null,
            'html'    => $mustangs->isEmpty() ? null : view('home._horse_card', ['mustang' => $mustangs[0], 'herd' => $service->herd($mustangs, Auth::user())])->render(),
        ]);
    }
}
