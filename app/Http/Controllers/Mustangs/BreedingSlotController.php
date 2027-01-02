<?php

namespace App\Http\Controllers\Mustangs;

use App\Http\Controllers\Controller;
use App\Models\Currency\Currency;
use App\Models\Mustang\BreedingSlot;
use App\Models\Mustang\Mustang;
use App\Models\User\User;
use App\Services\BreedingManager;
use App\Services\BreedingSlotManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BreedingSlotController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Breeding Slot Controller
    |--------------------------------------------------------------------------
    |
    | Handles displaying, giving and selling breeding slots.
    |
    */

    /**
     * Shows a mustang's breeding slots.
     *
     * @param string $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustangSlots($slug) {
        $mustang = $this->findMustang($slug);

        return view('mustang.breeding_slots', [
            'mustang' => $mustang,
            'free'    => BreedingManager::freeSlots($mustang),
            'total'   => BreedingManager::slotsFor($mustang),
            'slots'   => BreedingSlot::reserved()->where('mustang_id', $mustang->id)->with('holder', 'offeredBy', 'offeredTo', 'currency')->orderBy('id')->get(),
        ] + $this->formOptions());
    }

    /**
     * Shows the user's breeding slots: offered to them, theirs, and given to others.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        $user = Auth::user();
        $slots = BreedingSlot::reserved()->whereHas('mustang', fn ($query) => $query->whereNull('deleted_at'))->with('mustang.image', 'holder', 'offeredBy', 'offeredTo', 'currency')->orderBy('id');

        return view('home.breeding_slots', [
            'groups' => [
                'Offered to You'     => (clone $slots)->where('offered_to_id', $user->id)->get(),
                'Your Slots'         => (clone $slots)->where('holder_id', $user->id)->get(),
                'Given to Others'    => (clone $slots)->whereHas('mustang', fn ($query) => $query->where('user_id', $user->id))
                    ->where(fn ($query) => $query->whereNull('holder_id')->orWhere('holder_id', '!=', $user->id))->get(),
            ],
        ] + $this->formOptions());
    }

    /**
     * Reserves one of a mustang's slots for another user.
     *
     * @param string $slug
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postReserve(Request $request, BreedingSlotManager $service, $slug) {
        return $this->finish($service, $service->reserve($this->offerData($request), $this->findMustang($slug), Auth::user()), 'Slot reserved. It\'s theirs once they accept.');
    }

    /**
     * Does something with a slot.
     *
     * @param int    $id
     * @param string $action
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postAction(Request $request, BreedingSlotManager $service, $id, $action) {
        $user = Auth::user();
        switch ($action) {
            case 'accept':
                return $this->finish($service, $service->accept($request->only(['currency_id', 'price']), $id, $user), 'The slot is yours.');
            case 'cancel':
                return $this->finish($service, $service->cancelOffer($id, $user), 'Offer ended.');
            case 'pass-on':
                return $this->finish($service, $service->passOn($this->offerData($request), $id, $user), 'Slot offered. It\'s theirs once they accept.');
            case 'give-back':
                return $this->finish($service, $service->giveBack($id, $user), 'Slot given back.');
            case 'ask-back':
                $trade = $service->askBack($id, $user);

                return $trade ? redirect()->to($trade->url) : $this->finish($service, false, '');
        }
        abort(404);
    }

    /**
     * Shows what happened and goes back.
     *
     * @param BreedingSlotManager $service
     * @param mixed               $result
     * @param string              $message
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    private function finish($service, $result, $message) {
        if ($result) {
            flash($message)->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Reads who a slot is for, and its price.
     *
     * @return array
     */
    private function offerData(Request $request) {
        return $request->validate([
            'recipient_id' => 'required|integer',
            'price'        => 'nullable|integer|min:0|max:1000000000',
            'currency_id'  => 'nullable|integer',
        ], [], ['recipient_id' => 'user']);
    }

    /**
     * What the forms need.
     *
     * @return array
     */
    private function formOptions() {
        return [
            'userOptions' => Auth::check() ? User::visible()->where('id', '!=', Auth::user()->id)->orderBy('name')->pluck('name', 'id')->toArray() : [],
            'currencies'  => Currency::where('is_user_owned', 1)->where('allow_user_to_user', 1)->orderBy('sort_user', 'DESC')->pluck('name', 'id')->toArray(),
        ];
    }

    /**
     * Finds a mustang the user can see.
     *
     * @param string $slug
     *
     * @return Mustang
     */
    private function findMustang($slug) {
        return Mustang::geno(0)->visible(Auth::user())->where('slug', $slug)->firstOrFail();
    }
}
