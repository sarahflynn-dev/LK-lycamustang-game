<?php

namespace App\Http\Controllers\Admin;

use App\Facades\Settings;
use App\Http\Controllers\Controller;
use App\Models\Currency\Currency;
use App\Models\Feature\Feature;
use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangCategory;
use App\Models\Mustang\MustangDesignUpdate;
use App\Models\Species\Subtype;
use App\Services\DesignUpdateManager;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DesignController extends Controller {
    /**
     * Show the design index page.
     *
     * @param string $type
     * @param mixed  $status
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getDesignIndex(Request $request, $type, $status) {
        $requests = MustangDesignUpdate::where('status', ucfirst($status));
        $data = $request->only(['sort']);
        if (isset($data['sort'])) {
            switch ($data['sort']) {
                case 'newest':
                    $requests->sortNewest();
                    break;
                case 'oldest':
                    $requests->sortOldest();
                    break;
            }
        } else {
            $requests->sortOldest();
        }
        if ($type == 'geno-approvals') {
            $requests = $requests->genos();
        } else {
            $requests = $requests->mustangs();
        }

        return view('admin.designs.index', [
            'requests'   => $requests->paginate(30)->appends($request->query()),
            'isGeno'     => ($type == 'geno-approvals'),
            'fees'       => [
                'first'    => Settings::get('registration_fee_first'),
                'update'   => Settings::get('registration_fee_update'),
                'currency' => Settings::get('registration_fee_currency'),
            ],
            'currencies' => Currency::where('is_user_owned', 1)->orderBy('sort_user', 'DESC')->pluck('name', 'id')->all(),
        ]);
    }

    /**
     * Saves the registration fees, shown above the Registration queue.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postRegistrationFees(Request $request) {
        abort_unless(Auth::user()->hasPower('edit_site_settings'), 404);
        $data = $request->validate([
            'registration_fee_first'    => 'required|integer|min:0|max:1000000',
            'registration_fee_update'   => 'required|integer|min:0|max:1000000',
            'registration_fee_currency' => ['required', Rule::exists('currencies', 'id')->where('is_user_owned', 1)],
        ], [], [
            'registration_fee_first'  => 'first registration fee',
            'registration_fee_update' => 'update fee',
        ]);
        foreach ($data as $key => $value) {
            DB::table('site_settings')->where('key', $key)->update(['value' => $value]);
        }
        flash('Registration fees saved.')->success();

        return redirect()->back();
    }

    /**
     * Show the design action confirmation modal.
     *
     * @param mixed $id
     * @param mixed $action
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getDesignConfirmation(DesignUpdateManager $service, $id, $action) {
        $r = MustangDesignUpdate::where('id', $id)->where('status', 'Pending')->first();
        if (!$r) {
            abort(404);
        }

        return view('admin.designs._'.($action == 'approve' && $r->isRegistration ? 'approve_registration' : $action.'_request').'_modal', [
            'request' => $r,
        ] + ($action == 'approve' && !$r->isRegistration ? [
            'categories' => MustangCategory::orderBy('sort')->get(),
            'subtypes'   => Subtype::where('species_id', $r->species_id)->orderBy('sort', 'DESC')->pluck('name', 'id')->all(),
            'features'   => Feature::getDropdownItems(1),
            'traits'     => $service->genoTraits($r),
        ] : []));
    }

    public function postDesign($id, $action, Request $request, DesignUpdateManager $service) {
        $r = MustangDesignUpdate::where('id', $id)->where('status', 'Pending')->first();
        if (!$r) {
            flash('This request has already been processed.')->error();

            return redirect()->back();
        }
        if ($action == 'approve' && $r->isRegistration) {
            if ($service->approveRegistration($r, Auth::user())) {
                flash('Registration approved.')->success();
            } else {
                foreach ($service->errors()->getMessages()['error'] as $error) {
                    flash($error)->error();
                }
            }

            return redirect()->back();
        }
        if ($action == 'approve') {
            $request->validate(
                Mustang::nameRules($r->mustang_id) + Mustang::heightRules(false)
                + Arr::only(Mustang::$genoRules, ['breed', 'sex', 'temperament', 'genotype', 'phenotype', 'anomaly'])
                + [
                    'subtype_id'     => ['nullable', Rule::exists('subtypes', 'id')->where('species_id', $r->species_id)],
                    'feature_id'     => 'nullable|array',
                    'feature_id.*'   => 'nullable|exists:features,id',
                    'feature_data.*' => 'nullable|string|max:255',
                ],
                [],
                ['subtype_id' => 'build', 'feature_id.*' => 'trait', 'feature_data.*' => 'extra info']
            );
        }

        if ($action == 'cancel' && $service->cancelRequest($request->only(['staff_comments', 'preserve_queue']), $r, Auth::user())) {
            flash('Request cancelled successfully.')->success();
        } elseif ($action == 'approve' && $service->approveRequest($request->only([
            'mustang_category_id', 'number', 'slug', 'description',
            'name', 'registered_name', 'height',
            'is_giftable', 'is_tradeable', 'is_sellable', 'sale_value',
            'transferrable_at', 'set_active', 'invalidate_old', 'remove_geno_image',
            'edit_geno', 'notify_changes',
            'breed', 'sex', 'temperament', 'genotype', 'phenotype', 'anomaly',
            'subtype_id', 'feature_id', 'feature_data',
        ]), $r, Auth::user())) {
            flash('Request approved successfully.')->success();
        } elseif ($action == 'reject' && $service->rejectRequest($request->only(['staff_comments']), $r, Auth::user())) {
            flash('Request rejected successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }
}
