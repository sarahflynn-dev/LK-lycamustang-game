<?php

namespace App\Http\Controllers\Mustangs;

use App\Facades\Settings;
use App\Http\Controllers\Controller;
use App\Models\Currency\Currency;
use App\Models\Gallery\GallerySubmission;
use App\Models\Item\Item;
use App\Models\Item\ItemCategory;
use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangCurrency;
use App\Models\Mustang\MustangItem;
use App\Models\Mustang\MustangProfile;
use App\Models\Mustang\MustangTransfer;
use App\Models\User\User;
use App\Models\User\UserCurrency;
use App\Models\User\UserItem;
use App\Services\CurrencyManager;
use App\Services\DesignUpdateManager;
use App\Services\InventoryManager;
use App\Services\LikeService;
use App\Services\MustangManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Route;

class MustangController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Mustang Controller
    |--------------------------------------------------------------------------
    |
    | Handles displaying and acting on a mustang.
    |
    */

    /**
     * Create a new controller instance.
     */
    public function __construct() {
        $this->middleware(function ($request, $next) {
            $slug = Route::current()->parameter('slug');
            $query = Mustang::geno(0)->where('slug', $slug);
            if (!(Auth::check() && Auth::user()->hasPower('manage_mustangs'))) {
                $query->where('is_visible', 1);
            }
            $this->mustang = $query->first();
            if (!$this->mustang) {
                abort(404);
            }

            $this->mustang->updateOwner();

            if (config('lorekeeper.extensions.previous_and_next_mustangs.display')) {
                $query = Mustang::geno(0);
                // Get only mustangs of this category if pull number is limited to category
                if (config('lorekeeper.settings.mustang_pull_number') === 'category') {
                    $query->where('mustang_category_id', $this->mustang->mustang_category_id);
                }

                if (!(Auth::check() && Auth::user()->hasPower('manage_mustangs'))) {
                    $query->where('is_visible', 1);
                }

                // Get the previous and next mustangs, if they exist
                $prevCharName = null;
                $prevCharUrl = null;
                $nextCharName = null;
                $nextCharUrl = null;

                if ($query->count()) {
                    $mustangs = $query->orderBy('number', 'DESC')->get();

                    // Filter
                    $lowerChar = $mustangs->where('number', '<', $this->mustang->number)->first();
                    $higherChar = $mustangs->where('number', '>', $this->mustang->number)->last();
                }

                if (config('lorekeeper.extensions.previous_and_next_mustangs.reverse') == 0) {
                    $nextMustang = $lowerChar;
                    $previousMustang = $higherChar;
                } else {
                    $previousMustang = $lowerChar;
                    $nextMustang = $higherChar;
                }

                if (!$previousMustang || $previousMustang->id == $this->mustang->id) {
                    $previousMustang = null;
                } else {
                    $prevCharName = $previousMustang->fullName;
                    $prevCharUrl = $previousMustang->url;
                }

                if (!$nextMustang || $nextMustang->id == $this->mustang->id) {
                    $nextMustang = null;
                } else {
                    $nextCharName = $nextMustang->fullName;
                    $nextCharUrl = $nextMustang->url;
                }

                $extPrevAndNextBtns = ['prevCharName' => $prevCharName, 'prevCharUrl' => $prevCharUrl, 'nextCharName' => $nextCharName, 'nextCharUrl' => $nextCharUrl];
                View::share('extPrevAndNextBtns', $extPrevAndNextBtns);
            }

            return $next($request);
        });
    }

    /**
     * Shows a mustang's masterlist entry.
     *
     * @param string $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustang($slug) {
        return view('mustang.mustang', [
            'mustang'               => $this->mustang,
            'showMention'           => true,
            'extPrevAndNextBtnsUrl' => '',
        ]);
    }

    /**
     * Shows a mustang's profile.
     *
     * @param string $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustangProfile($slug) {
        return view('mustang.profile', [
            'mustang'               => $this->mustang,
            'extPrevAndNextBtnsUrl' => '/profile',
        ]);
    }

    /**
     * Shows a mustang's edit profile page.
     *
     * @param string $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditMustangProfile($slug) {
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
     * Edits a mustang's profile.
     *
     * @param App\Services\MustangManager $service
     * @param string                      $slug
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEditMustangProfile(Request $request, MustangManager $service, $slug) {
        if (!Auth::check()) {
            abort(404);
        }

        $isMod = Auth::user()->hasPower('manage_mustangs');
        $isOwner = ($this->mustang->user_id == Auth::user()->id);
        if (!$isMod && !$isOwner) {
            abort(404);
        }

        // The Registered Title is chosen through Registration, so only the name is edited here
        $request->validate(MustangProfile::$rules + ($this->mustang->is_geno ? [] : ['name' => Mustang::nameRules()['name']]), MustangProfile::$messages);

        // Staff can also change the mustang's number and code here
        $changeCode = $isMod && !$this->mustang->is_geno && $request->has('slug');
        if ($changeCode) {
            $request->validate(['number' => 'required', 'slug' => 'required|alpha_dash']);
            if (!$service->updateMustangCode($this->mustang, $request->get('number'), $request->get('slug'), Auth::user())) {
                foreach ($service->errors()->getMessages()['error'] as $error) {
                    flash($error)->error();
                }

                return redirect()->back()->withInput();
            }
        }

        if ($service->updateMustangProfile($request->only([
            'name', 'link', 'text', 'is_gift_art_allowed', 'is_gift_writing_allowed', 'is_trading', 'alert_user',
            'custom_art_type', 'custom_gallery_submission_id', 'custom_art_url', 'custom_art_credit',
        ]), $this->mustang, Auth::user(), !$isOwner)) {
            flash('Profile edited successfully.')->success();
            // The page address follows the code, so go to the new one if it changed
            if ($changeCode) {
                return redirect()->to($this->mustang->fresh()->url.'/profile/edit');
            }
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Shows a mustang's gallery.
     *
     * @param string $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustangGallery(Request $request, $slug) {
        return view('mustang.gallery', [
            'mustang'               => $this->mustang,
            'extPrevAndNextBtnsUrl' => '/gallery',
            'submissions'           => GallerySubmission::whereIn('id', $this->mustang->gallerySubmissions->pluck('gallery_submission_id')->toArray())->visible(Auth::user() ?? null)->orderBy('created_at', 'DESC')->paginate(20),
        ]);
    }

    /**
     * Shows a mustang's images.
     *
     * @param string $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustangImages($slug) {
        return view('mustang.images', [
            'user'                  => Auth::check() ? Auth::user() : null,
            'mustang'               => $this->mustang,
            'extPrevAndNextBtnsUrl' => '/images',
        ]);
    }

    /**
     * Shows a mustang's inventory.
     *
     * @param string $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustangInventory($slug) {
        $categories = ItemCategory::visible(Auth::check() ? Auth::user() : null)->where('is_mustang_owned', '1')->orderBy('sort', 'DESC')->get();
        $itemOptions = Item::whereIn('item_category_id', $categories->pluck('id'));

        $items = count($categories) ?
            $this->mustang->items()
                ->with('category')
                ->where('count', '>', 0)
                ->orderByRaw('FIELD(item_category_id,'.implode(',', $categories->pluck('id')->toArray()).')')
                ->orderBy('name')
                ->orderBy('updated_at')
                ->get()
                ->groupBy(['item_category_id', 'id']) :
            $this->mustang->items()
                ->with('category')
                ->where('count', '>', 0)
                ->orderBy('name')
                ->orderBy('updated_at')
                ->get()
                ->groupBy(['item_category_id', 'id']);

        return view('mustang.inventory', [
            'mustang'               => $this->mustang,
            'extPrevAndNextBtnsUrl' => '/inventory',
            'categories'            => $categories->keyBy('id'),
            'items'                 => $items,
            'logs'                  => $this->mustang->getItemLogs(),
        ] + (Auth::check() && (Auth::user()->hasPower('edit_inventories') || Auth::user()->id == $this->mustang->user_id) ? [
            'itemOptions' => $itemOptions->pluck('name', 'id'),
            'page'        => 'mustang',
        ] : []));
    }

    /**
     * Shows a mustang's bank.
     *
     * @param string $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustangBank($slug) {
        $mustang = $this->mustang;

        return view('mustang.bank', [
            'mustang'               => $this->mustang,
            'extPrevAndNextBtnsUrl' => '/bank',
            'currencies'            => $mustang->getCurrencies(true),
            'logs'                  => $this->mustang->getCurrencyLogs(),
        ] + (Auth::check() && Auth::user()->id == $this->mustang->user_id ? [
            'takeCurrencyOptions' => Currency::where('allow_mustang_to_user', 1)->where('is_user_owned', 1)->where('is_mustang_owned', 1)->whereIn('id', MustangCurrency::where('mustang_id', $this->mustang->id)->pluck('currency_id')->toArray())->orderBy('sort_mustang', 'DESC')->pluck('name', 'id')->toArray(),
            'giveCurrencyOptions' => Currency::where('allow_user_to_mustang', 1)->where('is_user_owned', 1)->where('is_mustang_owned', 1)->whereIn('id', UserCurrency::where('user_id', Auth::user()->id)->pluck('currency_id')->toArray())->orderBy('sort_user', 'DESC')->pluck('name', 'id')->toArray(),

        ] : []) + (Auth::check() && (Auth::user()->hasPower('edit_inventories') || Auth::user()->id == $this->mustang->user_id) ? [
            'currencyOptions' => Currency::where('is_mustang_owned', 1)->orderBy('sort_mustang', 'DESC')->pluck('name', 'id')->toArray(),
        ] : []));
    }

    /**
     * Transfers currency between the user and mustang.
     *
     * @param App\Services\MustangManager $service
     * @param string                      $slug
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCurrencyTransfer(Request $request, CurrencyManager $service, $slug) {
        if (!Auth::check()) {
            abort(404);
        }

        $action = $request->get('action');
        $sender = ($action == 'take') ? $this->mustang : Auth::user();
        $recipient = ($action == 'take') ? Auth::user() : $this->mustang;

        if ($service->transferMustangCurrency($sender, $recipient, Currency::where(($action == 'take') ? 'allow_mustang_to_user' : 'allow_user_to_mustang', 1)->where('id', $request->get(($action == 'take') ? 'take_currency_id' : 'give_currency_id'))->first(), $request->get('quantity'))) {
            flash('Currency transferred successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Handles inventory item processing, including transferring items between the user and mustang.
     *
     * @param App\Services\MustangManager $service
     * @param string                      $slug
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postInventoryEdit(Request $request, InventoryManager $service, $slug) {
        if (!Auth::check()) {
            abort(404);
        }
        switch ($request->get('action')) {
            default:
                flash('Invalid action selected.')->error();
                break;
            case 'give':
                $sender = Auth::user();
                $recipient = $this->mustang;

                if ($service->transferMustangStack($sender, $recipient, UserItem::find($request->get('stack_id')), $request->get('stack_quantity'), Auth::user())) {
                    flash('Item transferred successfully.')->success();
                } else {
                    foreach ($service->errors()->getMessages()['error'] as $error) {
                        flash($error)->error();
                    }
                }
                break;
            case 'name':
                return $this->postName($request, $service);
                break;
            case 'delete':
                return $this->postDelete($request, $service);
                break;
            case 'take':
                return $this->postItemTransfer($request, $service);
                break;
        }

        return redirect()->back();
    }

    /**
     * Shows a mustang's currency logs.
     *
     * @param string $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustangCurrencyLogs($slug) {
        return view('mustang.currency_logs', [
            'mustang'               => $this->mustang,
            'extPrevAndNextBtnsUrl' => '/currency-logs',
            'logs'                  => $this->mustang->getCurrencyLogs(0),
        ]);
    }

    /**
     * Shows a mustang's item logs.
     *
     * @param mixed $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustangItemLogs($slug) {
        return view('mustang.item_logs', [
            'mustang'               => $this->mustang,
            'extPrevAndNextBtnsUrl' => '/item-logs',
            'logs'                  => $this->mustang->getItemLogs(0),
        ]);
    }

    /**
     * Shows a mustang's ownership logs.
     *
     * @param string $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustangOwnershipLogs($slug) {
        return view('mustang.ownership_logs', [
            'mustang'               => $this->mustang,
            'extPrevAndNextBtnsUrl' => '/ownership',
            'logs'                  => $this->mustang->getOwnershipLogs(0),
        ]);
    }

    /**
     * Shows a mustang's ownership logs.
     *
     * @param string $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustangLogs($slug) {
        return view('mustang.mustang_logs', [
            'mustang'               => $this->mustang,
            'extPrevAndNextBtnsUrl' => '/change-log',
            'logs'                  => $this->mustang->getMustangLogs(),
        ]);
    }

    /**
     * Shows a mustang's submissions.
     *
     * @param mixed $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustangSubmissions($slug) {
        return view('mustang.submission_logs', [
            'mustang'               => $this->mustang,
            'extPrevAndNextBtnsUrl' => '/submissions',
            'logs'                  => $this->mustang->getSubmissions(),
        ]);
    }

    /**
     * Shows a mustang's transfer page.
     *
     * @param string $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getTransfer($slug) {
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
     * Opens a transfer request for a mustang.
     *
     * @param App\Services\MustangManager $service
     * @param string                      $slug
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postTransfer(Request $request, MustangManager $service, $slug) {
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
     * Cancels a transfer request for a mustang.
     *
     * @param App\Services\MustangManager $service
     * @param string                      $slug
     * @param int                         $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCancelTransfer(Request $request, MustangManager $service, $slug, $id) {
        if (!Auth::check()) {
            abort(404);
        }

        if ($service->cancelTransfer(['transfer_id' => $id], Auth::user())) {
            flash('Transfer cancelled.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Shows a mustang's design update approval page.
     *
     * @param string $slug
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustangApproval($slug) {
        if (!Auth::check() || $this->mustang->user_id != Auth::user()->id) {
            abort(404);
        }

        $queueOpen = Settings::get('is_design_updates_open');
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
     * Opens a new design update approval request for a mustang.
     *
     * @param App\Services\DesignUpdateManager $service
     * @param string                           $slug
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postMustangApproval($slug, DesignUpdateManager $service) {
        if (!Auth::check() || $this->mustang->user_id != Auth::user()->id) {
            abort(404);
        }

        if ($request = $service->createDesignUpdateRequest($this->mustang, Auth::user())) {
            flash('Successfully created a new registration draft.')->success();

            return redirect()->to($request->url);
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Likes a mustang (Likes extension).
     *
     * @param string $slug
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postLike(LikeService $service, $slug) {
        if ($service->like($this->mustang, Auth::user())) {
            flash('Mustang '.__('likes.liked').'!')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Sets a mustang's home and faction (World Expansion).
     *
     * @param string $slug
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postWorld(Request $request, \App\Services\WorldExpansion\HomeService $service, $slug) {
        if (!Auth::check()) {
            abort(404);
        }
        $isMod = Auth::user()->hasPower('manage_mustangs');
        if (!$isMod && $this->mustang->user_id != Auth::user()->id) {
            abort(404);
        }
        if ($service->update($this->mustang, $request->only(['home', 'faction']), Auth::user(), $isMod)) {
            flash('Home and faction saved.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Transfers inventory items back to a user.
     *
     * @param App\Services\InventoryManager $service
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    private function postItemTransfer(Request $request, InventoryManager $service) {
        if ($service->transferMustangStack($this->mustang, $this->mustang->user, MustangItem::find($request->get('ids')), $request->get('quantities'), Auth::user())) {
            flash('Item transferred successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Names an inventory stack.
     *
     * @param App\Services\MustangManager $service
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    private function postName(Request $request, InventoryManager $service) {
        $request->validate([
            'stack_name' => 'nullable|max:100',
        ]);

        if ($service->nameStack($this->mustang, MustangItem::find($request->get('ids')), $request->get('stack_name'), Auth::user())) {
            flash('Item named successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Deletes an inventory stack.
     *
     * @param App\Services\MustangManager $service
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    private function postDelete(Request $request, InventoryManager $service) {
        if ($service->deleteStack($this->mustang, MustangItem::find($request->get('ids')), $request->get('quantities'), Auth::user())) {
            flash('Item deleted successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }
}
