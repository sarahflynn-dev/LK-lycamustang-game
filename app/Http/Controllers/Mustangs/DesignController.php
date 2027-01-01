<?php

namespace App\Http\Controllers\Mustangs;

use App\Http\Controllers\Controller;
use App\Models\Feature\Feature;
use App\Models\Item\Item;
use App\Models\Item\ItemCategory;
use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangDesignUpdate;
use App\Models\Rarity;
use App\Models\Species\Species;
use App\Models\Species\Subtype;
use App\Models\User\User;
use App\Models\User\UserItem;
use App\Services\DesignUpdateManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class DesignController extends Controller {
    /**
     * Shows the index of mustang design update submissions.
     *
     * @param string $type
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getDesignUpdateIndex($type = null) {
        $requests = MustangDesignUpdate::where('user_id', Auth::user()->id);
        if (!$type) {
            $type = 'draft';
        }
        $requests->where('status', ucfirst($type));

        return view('mustang.design.index', [
            'requests' => $requests->orderBy('id', 'DESC')->paginate(20),
            'status'   => $type,
        ]);
    }

    /**
     * Shows a design update request, with all of its sections on one page.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getDesignUpdate($id) {
        $r = $this->findViewable($id);

        if ($r->status == 'Draft' && $r->user_id == Auth::user()->id) {
            $inventory = UserItem::with('item')->whereNull('deleted_at')->where('count', '>', '0')->where('user_id', $r->user_id)->get();
        } else {
            $inventory = isset($r->data['user']) ? parseAssetData($r->data['user']) : null;
        }

        return view('mustang.design.request', [
            'request'     => $r,
            'users'       => User::query()->orderBy('name')->pluck('name', 'id')->toArray(),
            'categories'  => ItemCategory::visible(Auth::user())->orderBy('sort', 'DESC')->get(),
            'inventory'   => $inventory,
            'items'       => Item::all()->keyBy('id'),
            'item_filter' => Item::orderBy('name')->get()->keyBy('id'),
            'page'        => 'update',
        ] + ($r->isRegistration ? [] : [
            'specieses' => ['0' => 'Select Species'] + Species::visible()->orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'subtypes'  => ['0' => 'No Build'] + Subtype::visible()->where('species_id', '=', $r->species_id)->orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'rarities'  => ['0' => 'No Rarity'] + Rarity::orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'features'  => Feature::getDropdownItems(),
        ]));
    }

    /**
     * Each section used to have its own page. Old links go to that section of the request.
     *
     * @param int    $id
     * @param string $section
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function getSection($id, $section) {
        $r = $this->findViewable($id);
        // Registering doesn't change traits
        abort_if($r->isRegistration && $section == 'traits', 404);

        return redirect()->to($r->url.'#section-'.$section);
    }

    /**
     * Edits a design update request's comments section.
     *
     * @param App\Services\DesignUpdateManager $service
     * @param int                              $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postComments(Request $request, DesignUpdateManager $service, $id) {
        $r = MustangDesignUpdate::find($id);
        if (!$r) {
            abort(404);
        }
        if ($r->user_id != Auth::user()->id) {
            abort(404);
        }

        if ($service->saveRequestComment($request->only(['comments']), $r)) {
            flash('Request edited successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return $this->toSection($r, 'comments');
    }

    /**
     * Edits a design update request's image upload section.
     *
     * @param App\Services\DesignUpdateManager $service
     * @param int                              $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postImage(Request $request, DesignUpdateManager $service, $id) {
        $r = MustangDesignUpdate::find($id);
        if (!$r) {
            abort(404);
        }
        if ($r->user_id != Auth::user()->id && !Auth::user()->hasPower('manage_mustangs')) {
            abort(404);
        }
        // A Geno's approved design becomes its base artwork, so it must be exactly the artwork size. Registration artwork can be any size
        $validator = Validator::make(
            $request->all(),
            ($r->isRegistration ? [] : ['image' => 'nullable|mimes:jpeg,jpg,gif,png|max:20480|'.\App\Models\Mustang\MustangImage::artSizeRule()])
            + MustangDesignUpdate::$imageRules + ['registered_name' => 'nullable|string|max:100'],
            \App\Models\Mustang\MustangImage::artSizeMessages()
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                flash($error)->error();
            }

            // The page also has the add-ons form, which would forget what's attached if its choices weren't sent along
            return $this->toSection($r, 'image')->withInput($request->except('image') + [
                'stack_id'       => array_keys($r->inventory),
                'stack_quantity' => array_values($r->inventory),
            ]);
        }

        $useAdmin = ($r->status != 'Draft' || $r->user_id != Auth::user()->id) && Auth::user()->hasPower('manage_mustangs');
        if ($service->saveRequestImage($request->all(), $r, $useAdmin)) {
            flash('Request edited successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return $this->toSection($r, 'image');
    }

    /**
     * Edits a design update request's addons section.
     *
     * @param App\Services\DesignUpdateManager $service
     * @param int                              $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postAddons(Request $request, DesignUpdateManager $service, $id) {
        $r = MustangDesignUpdate::find($id);
        if (!$r) {
            abort(404);
        }
        if ($r->user_id != Auth::user()->id) {
            abort(404);
        }

        if ($service->saveRequestAddons($request->all(), $r)) {
            flash('Request edited successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return $this->toSection($r, 'addons');
    }

    /**
     * Shows the edit image subtype portion of the modal.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getFeaturesSubtype(Request $request) {
        $species = $request->input('species');
        $id = $request->input('id');

        return view('mustang.design._features_subtype', [
            'subtypes' => ['0' => 'Select Build'] + Subtype::visible()->where('species_id', '=', $species)->orderBy('sort', 'DESC')->pluck('name', 'id')->toArray(),
            'subtype'  => $id,
        ]);
    }

    /**
     * Edits a design update request's features section.
     *
     * @param App\Services\DesignUpdateManager $service
     * @param int                              $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postFeatures(Request $request, DesignUpdateManager $service, $id) {
        $r = MustangDesignUpdate::find($id);
        // Registering doesn't change traits
        abort_if($r && $r->isRegistration, 404);
        if (!$r) {
            abort(404);
        }
        if ($r->user_id != Auth::user()->id) {
            abort(404);
        }

        if ($service->saveRequestFeatures($request->all(), $r)) {
            flash('Request edited successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return $this->toSection($r, 'traits');
    }

    /**
     * Shows the design update request submission confirmation modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getConfirm($id) {
        $r = MustangDesignUpdate::find($id);
        if (!$r || ($r->user_id != Auth::user()->id && !Auth::user()->hasPower('manage_mustangs'))) {
            abort(404);
        }

        return view('mustang.design._confirm_modal', [
            'request' => $r,
        ]);
    }

    /**
     * Submits a design update request for approval.
     *
     * @param App\Services\DesignUpdateManager $service
     * @param int                              $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postSubmit(DesignUpdateManager $service, $id) {
        $r = MustangDesignUpdate::find($id);
        if (!$r) {
            abort(404);
        }
        if ($r->user_id != Auth::user()->id) {
            abort(404);
        }

        if ($service->submitRequest($r)) {
            flash('Request submitted successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Shows the design update request deletion confirmation modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getDelete($id) {
        $r = MustangDesignUpdate::find($id);
        if (!$r || ($r->user_id != Auth::user()->id && !Auth::user()->hasPower('manage_mustangs'))) {
            abort(404);
        }

        return view('mustang.design._delete_modal', [
            'request' => $r,
        ]);
    }

    /**
     * Deletes a design update request.
     *
     * @param App\Services\DesignUpdateManager $service
     * @param int                              $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDelete(DesignUpdateManager $service, $id) {
        $r = MustangDesignUpdate::find($id);
        if (!$r) {
            abort(404);
        }
        if ($r->user_id != Auth::user()->id) {
            abort(404);
        }

        if ($service->deleteRequest($r)) {
            flash('Request deleted successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->to('designs');
    }

    /**
     * Finds a request that the user is allowed to see: their own, or any for masterlist staff.
     *
     * @param int $id
     *
     * @return MustangDesignUpdate
     */
    private function findViewable($id) {
        $r = MustangDesignUpdate::find($id);
        if (!$r || ($r->user_id != Auth::user()->id && !Auth::user()->hasPower('manage_mustangs'))) {
            abort(404);
        }

        return $r;
    }

    /**
     * Returns to the section that was just saved, where the result is shown.
     *
     * @param MustangDesignUpdate $r
     * @param string              $section
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    private function toSection($r, $section) {
        return redirect()->to($r->url.'#section-'.$section)->with('design_section', $section);
    }
}
