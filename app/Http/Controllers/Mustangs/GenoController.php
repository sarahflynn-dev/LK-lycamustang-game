<?php

namespace App\Http\Controllers\Mustangs;

use App\Facades\Settings;
use App\Http\Controllers\Controller;
use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangTransfer;
use App\Models\User\User;
use App\Services\DesignUpdateManager;
use App\Services\GenoStudioManager;
use App\Services\MustangManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Route;

class GenoController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Geno Controller
    |--------------------------------------------------------------------------
    |
    | Handles displaying and acting on a Geno.
    |
    */

    /**
     * Create a new controller instance.
     */
    public function __construct() {
        $this->middleware(function ($request, $next) {
            $id = Route::current()->parameter('id');
            $check = Mustang::where('id', $id)->first();
            if (!$check) {
                abort(404);
            }

            if ($check->is_geno) {
                $query = Mustang::geno(1)->where('id', $id);
                if (!(Auth::check() && Auth::user()->hasPower('manage_mustangs'))) {
                    $query->where('is_visible', 1);
                }
                $this->mustang = $query->first();
                if (!$this->mustang) {
                    abort(404);
                }
                $this->mustang->updateOwner();

                return $next($request);
            } else {
                return redirect('/mustang/'.$check->slug);
            }
        });
    }

    /**
     * Shows a Geno's masterlist entry.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustang($id) {
        return view('mustang.geno.mustang', [
            'mustang' => $this->mustang,
        ]);
    }

    /**
     * Shows the Geno Studio, where the owner can change a Geno with items.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getStudio(GenoStudioManager $service, $id) {
        $this->checkOwner();

        return view('mustang.geno.studio', [
            'mustang' => $this->mustang,
            'items'   => $service->items(Auth::user()),
            'edits'   => $this->mustang->genoEdits()->get(),
        ]);
    }

    /**
     * Shows what an item would do to a Geno.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getStudioPreview(Request $request, GenoStudioManager $service, $id) {
        $this->checkOwner();
        $preview = $service->preview($this->mustang, (int) $request->input('item_id'), Auth::user());

        return response()->json($preview ?: ['error' => $service->errors()->first()]);
    }

    /**
     * Uses an item on a Geno.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postStudio(Request $request, GenoStudioManager $service, $id) {
        $this->checkOwner();
        if ($edit = $service->apply($this->mustang, (int) $request->input('item_id'), $request->input('token'), Auth::user())) {
            flash('Your Geno is now '.e($edit->new['phenotype']).' ('.e($edit->new['genotype']).').')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash(e($error))->error();
            }
        }

        return redirect()->to($this->mustang->url.'/studio');
    }

    /**
     * Shows the Re-Roll Geno or Re-Roll Foal window.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getReroll(GenoStudioManager $service, $id) {
        $this->checkOwner();
        $type = $this->mustang->rerollType(Auth::user()) ?? abort(404);

        return view('mustang.geno._reroll_modal', [
            'geno'        => $this->mustang,
            'isFoal'      => $type == 'foal',
            'canBeLethal' => $type == 'foal' && $service->canBeLethal($this->mustang),
            'items'       => $service->items(Auth::user(), $service::REROLL_TAGS[$type]),
        ]);
    }

    /**
     * Re-rolls a Geno with an item.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postReroll(Request $request, GenoStudioManager $service, $id) {
        $this->checkOwner();
        if ($edit = $service->rerollWithItem($this->mustang, (int) $request->input('item_id'), Auth::user())) {
            if ($service->isLost) {
                flash('You re-rolled your breeding, but it was non-viable. Your items have been consumed.')->error();

                // Its own page is gone
                return redirect()->to('mustangs/genos');
            }
            flash(e($this->mustang->fullName).' is now '.e($edit->new['phenotype']).' ('.e($edit->new['genotype']).').')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash(e($error))->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Shows a Geno's profile.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustangProfile($id) {
        return view('mustang.profile', [
            'mustang' => $this->mustang,
        ]);
    }

    /**
     * Shows a Geno's edit profile page.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditMustangProfile($id) {
        if (!Auth::check()) {
            abort(404);
        }

        $isMod = Auth::user()->hasPower('manage_mustangs');
        $isOwner = ($this->mustang->user_id == Auth::user()->id);
        if (!$isMod && !$isOwner) {
            abort(404);
        }

        return view('mustang.edit_profile', [
            'mustang' => $this->mustang,
        ]);
    }

    /**
     * Edits a Geno's profile.
     *
     * @param App\Services\MustangManager $service
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEditMustangProfile(Request $request, MustangManager $service, $id) {
        if (!Auth::check()) {
            abort(404);
        }

        $isMod = Auth::user()->hasPower('manage_mustangs');
        $isOwner = ($this->mustang->user_id == Auth::user()->id);
        if (!$isMod && !$isOwner) {
            abort(404);
        }

        if ($service->updateMustangProfile($request->only(['text', 'is_gift_art_allowed', 'is_trading', 'alert_user']), $this->mustang, Auth::user(), !$isOwner)) {
            flash('Profile edited successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Shows a Geno's ownership logs.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustangOwnershipLogs($id) {
        return view('mustang.ownership_logs', [
            'mustang'   => $this->mustang,
            'logs'      => $this->mustang->getOwnershipLogs(0),
        ]);
    }

    /**
     * Shows a Geno's ownership logs.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustangLogs($id) {
        return view('mustang.mustang_logs', [
            'mustang'   => $this->mustang,
            'logs'      => $this->mustang->getMustangLogs(),
        ]);
    }

    /**
     * Shows a Geno's submissions.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustangSubmissions($id) {
        return view('mustang.submission_logs', [
            'mustang'   => $this->mustang,
            'logs'      => $this->mustang->getSubmissions(),
        ]);
    }

    /**
     * Shows a Geno's transfer page.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getTransfer($id) {
        if (!Auth::check()) {
            abort(404);
        }

        $isMod = Auth::user()->hasPower('manage_mustangs');
        $isOwner = ($this->mustang->user_id == Auth::user()->id);
        if (!$isMod && !$isOwner) {
            abort(404);
        }

        return view('mustang.transfer', [
            'mustang'        => $this->mustang,
            'transfer'       => MustangTransfer::active()->where('mustang_id', $this->mustang->id)->first(),
            'cooldown'       => Settings::get('transfer_cooldown'),
            'transfersQueue' => Settings::get('open_transfers_queue'),
            'userOptions'    => User::visible()->orderBy('name')->pluck('name', 'id')->toArray(),
        ]);
    }

    /**
     * Opens a transfer request for a Geno.
     *
     * @param App\Services\MustangManager $service
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postTransfer(Request $request, MustangManager $service, $id) {
        if (!Auth::check()) {
            abort(404);
        }

        if ($service->createTransfer($request->only(['recipient_id', 'user_reason']), $this->mustang, Auth::user())) {
            flash('Transfer created successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Cancels a transfer request for a Geno.
     *
     * @param App\Services\MustangManager $service
     * @param int                         $id
     * @param int                         $id2
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCancelTransfer(Request $request, MustangManager $service, $id, $id2) {
        if (!Auth::check()) {
            abort(404);
        }

        if ($service->cancelTransfer(['transfer_id' => $id2], Auth::user())) {
            flash('Transfer cancelled.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Shows a Geno's approval page.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustangApproval($id) {
        if (!Auth::check() || $this->mustang->user_id != Auth::user()->id) {
            abort(404);
        }

        $queueOpen = Settings::get('is_genos_open');
        $request = $this->mustang->designUpdate()->active()->first();
        // An open request already has everything on its own page
        if ($queueOpen && $request) {
            return redirect()->to($request->url);
        }

        return view('mustang.update_form', [
            'mustang'   => $this->mustang,
            'queueOpen' => $queueOpen,
            'request'   => $request,
        ]);
    }

    /**
     * Opens a new design approval request for a Geno.
     *
     * @param App\Services\DesignUpdateManager $service
     * @param int                              $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postMustangApproval(DesignUpdateManager $service, $id) {
        if (!Auth::check() || $this->mustang->user_id != Auth::user()->id) {
            abort(404);
        }

        if ($request = $service->createDesignUpdateRequest($this->mustang, Auth::user())) {
            flash('Successfully created new Geno approval draft.')->success();

            return redirect()->to($request->url);
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Stops anyone but the Geno's owner.
     */
    private function checkOwner() {
        if (!Auth::check() || $this->mustang->user_id != Auth::user()->id) {
            abort(404);
        }
    }
}
