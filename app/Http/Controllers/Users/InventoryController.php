<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Models\Item\Item;
use App\Models\Item\ItemCategory;
use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangDesignUpdate;
use App\Models\Mustang\MustangItem;
use App\Models\Showcase\Showcase;
use App\Models\Showcase\ShowcaseStock;
use App\Models\Submission\Submission;
use App\Models\Trade;
use App\Models\User\User;
use App\Models\User\UserItem;
use App\Services\InventoryManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InventoryController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Inventory Controller
    |--------------------------------------------------------------------------
    |
    | Handles inventory management for the user.
    |
    */

    /**
     * Shows the user's inventory page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        $categories = ItemCategory::visible(Auth::check() ? Auth::user() : null)->orderBy('sort', 'DESC')->get();
        $items = count($categories) ?
            Auth::user()->items()
                ->where('count', '>', 0)
                ->orderByRaw('FIELD(item_category_id,'.implode(',', $categories->pluck('id')->toArray()).')')
                ->orderBy('name')
                ->orderBy('updated_at')
                ->get()
                ->groupBy(['item_category_id', 'id']) :
            Auth::user()->items()
                ->where('count', '>', 0)
                ->orderBy('name')
                ->orderBy('updated_at')
                ->get()
                ->groupBy(['item_category_id', 'id']);

        return view('home.inventory', [
            'categories'  => $categories->keyBy('id'),
            'items'       => $items,
            'userOptions' => User::visible()->where('id', '!=', Auth::user()->id)->orderBy('name')->pluck('name', 'id')->toArray(),
            'user'        => Auth::user(),
        ]);
    }

    /**
     * Shows the inventory stack modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getStack(Request $request, $id) {
        $first_instance = UserItem::withTrashed()->where('id', $id)->first();
        $readOnly = $request->get('read_only') ?: ((Auth::check() && $first_instance && ($first_instance->user_id == Auth::user()->id || Auth::user()->hasPower('edit_inventories'))) ? 0 : 1);
        $stack = UserItem::where([['user_id', $first_instance->user_id], ['item_id', $first_instance->item_id], ['count', '>', 0]])->get();
        $item = Item::where('id', $first_instance->item_id)->first();

        return view('home._inventory_stack', [
            'stack'            => $stack,
            'item'             => $item,
            'user'             => Auth::user(),
            'userOptions'      => ['' => 'Select User'] + User::visible()->where('id', '!=', $first_instance ? $first_instance->user_id : 0)->orderBy('name')->get()->pluck('verified_name', 'id')->toArray(),
            'readOnly'         => $readOnly,
            'mustangOptions'   => Mustang::visible()->geno(0)->where('user_id', optional(Auth::user())->id)->orderBy('sort', 'DESC')->get()->pluck('fullName', 'id')->toArray(),
        ]);
    }

    /**
     * Shows the inventory stack modal, for mustangs.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getMustangStack(Request $request, $id) {
        $first_instance = MustangItem::withTrashed()->where('id', $id)->first();
        $stack = MustangItem::where([['mustang_id', $first_instance->mustang_id], ['item_id', $first_instance->item_id], ['count', '>', 0]])->get();
        $item = Item::where('id', $first_instance->item_id)->first();

        $mustang = $first_instance->mustang;
        isset($stack->first()->mustang->user_id) ?
        $ownerId = $stack->first()->mustang->user_id : null;

        $hasPower = Auth::check() ? Auth::user()->hasPower('edit_inventories') : false;
        $readOnly = $request->get('read_only') ?: ((Auth::check() && $first_instance && (isset($ownerId) == true || $hasPower == true)) ? 0 : 1);

        return view('mustang._inventory_stack', [
            'stack'     => $stack,
            'item'      => $item,
            'user'      => Auth::user(),
            'has_power' => $hasPower,
            'readOnly'  => $readOnly,
            'mustang'   => $mustang,
            'owner_id'  => $ownerId ?? null,
        ]);
    }

    /**
     * Edits the inventory of involved users.
     *
     * @param App\Services\InventoryManager $service
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEdit(Request $request, InventoryManager $service) {
        if (!$request->ids) {
            flash('No items selected.')->error();
        }
        if (!$request->quantities) {
            flash('Quantities not set.')->error();
        }

        if ($request->ids && $request->quantities) {
            switch ($request->action) {
                default:
                    flash('Invalid action selected.')->error();
                    break;
                case 'transfer':
                    return $this->postTransfer($request, $service);
                    break;
                case 'delete':
                    return $this->postDelete($request, $service);
                    break;
                case 'mustangTransfer':
                    return $this->postTransferToMustang($request, $service);
                    break;
                case 'resell':
                    return $this->postResell($request, $service);
                    break;
                case 'act':
                    return $this->postAct($request);
                    break;
            }
        }

        return redirect()->back();
    }

    /**
     * Shows the inventory selection widget.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getSelector($id) {
        return view('widgets._inventory_select', [
            'user' => Auth::user(),
        ]);
    }

    /**
     * Show the account search page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getAccountSearch(Request $request) {
        $item = Item::released()->find($request->only(['item_id']))->first();
        $user = Auth::user();

        if ($item) {
            // Gather all instances of this item in the user's inventory
            $userItems = UserItem::where('user_id', $user->id)->where('item_id', $item->id)->where('count', '>', 0)->get();

            // Gather the user's mustangs and the items they own
            $mustangs = Mustang::where('user_id', $user->id)->orderBy('slug', 'ASC')->get();
            $mustangItems = MustangItem::whereIn('mustang_id', $mustangs->pluck('id')->toArray())->where('item_id', $item->id)->where('count', '>', 0)->get();

            // Gather hold locations
            $designUpdates = MustangDesignUpdate::where('user_id', $user->id)->whereNotNull('data')->get();
            $trades = Trade::where('sender_id', $user->id)->orWhere('recipient_id', $user->id)->get();
            $submissions = Submission::where('user_id', $user->id)->whereNotNull('data')->get();

            // Items in the user's showcases (Showcases extension)
            $showcaseItems = ShowcaseStock::with('showcase')->whereIn('showcase_id', Showcase::where('user_id', $user->id)->pluck('id'))->where('item_id', $item->id)->where('quantity', '>', 0)->get();
        }

        return view('home.account_search', [
            'item'           => $item ? $item : null,
            'items'          => Item::orderBy('name')->released()->pluck('name', 'id'),
            'userItems'      => $item ? $userItems : null,
            'mustangItems'   => $item ? $mustangItems : null,
            'mustangs'       => $item ? $mustangs : null,
            'designUpdates'  => $item ? $designUpdates : null,
            'trades'         => $item ? $trades : null,
            'submissions'    => $item ? $submissions : null,
            'showcaseItems'  => $item ? $showcaseItems : null,
        ]);
    }

    /**
     * Show the full inventory page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getFullInventory() {
        $user = Auth::user();

        // Gather the user's mustangs
        $mustangs = $user->allMustangs;

        if (!Auth::check() || !$user->hasPower('manage_mustangs')) {
            $mustangs = $mustangs->where('is_visible', 1);
        }

        // Set up Categories
        $categories = ItemCategory::visible(Auth::check() ? Auth::user() : null)->orderBy('sort', 'DESC')->get();

        if (count($categories)) {
            $items =
                Auth::user()->items()
                    ->where('count', '>', 0)
                    ->orderByRaw('FIELD(item_category_id,'.implode(',', $categories->pluck('id')->toArray()).')')
                    ->orderBy('name')
                    ->orderBy('updated_at')
                    ->get();
            foreach ($mustangs as $mustang) {
                $itemCollect = $mustang->items()
                    ->where('count', '>', 0)
                    ->orderByRaw('FIELD(item_category_id,'.implode(',', $categories->pluck('id')->toArray()).')')
                    ->orderBy('name')
                    ->orderBy('updated_at')
                    ->get();
                isset($items) ? $items = $items->mergeRecursive($itemCollect) : $items = $itemCollect;
            }
        } else {
            $items =
                Auth::user()->items()
                    ->where('count', '>', 0)
                    ->orderBy('name')
                    ->orderBy('updated_at')
                    ->get();
            foreach ($mustangs as $mustang) {
                $itemCollect = $mustang->items()
                    ->where('count', '>', 0)
                    ->orderBy('name')
                    ->orderBy('updated_at')
                    ->get();
                isset($items) ? $items = $items->mergeRecursive($itemCollect) : $items = $itemCollect;
            }
        }

        return view('home.inventory_full', [
            'categories' => $categories->keyBy('id'),
            'items'      => $items->sortBy('name')->sortBy('updated_at')->groupBy(['item_category_id', 'id']),
            'user'       => $user,
            'mustangs'   => $mustangs,
        ]);
    }

    /**
     * Shows the confirmation modal for inventory consolidation.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getConsolidateInventory(Request $request) {
        return view('home._inventory_consolidate');
    }

    /**
     * Consolidates the user's inventory.
     *
     * @param App\Services\InventoryManager $service
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postConsolidateInventory(Request $request, InventoryManager $service) {
        if ($service->consolidateInventory(Auth::user())) {
            flash('Inventory consolidated.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Transfers inventory items to another user.
     *
     * @param App\Services\InventoryManager $service
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    private function postTransfer(Request $request, InventoryManager $service) {
        if ($service->transferStack(Auth::user(), User::visible()->where('id', $request->get('user_id'))->first(), UserItem::find($request->get('ids')), $request->get('quantities'))) {
            flash('Item transferred successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Transfers inventory items to a mustang.
     *
     * @param App\Services\InventoryManager $service
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    private function postTransferToMustang(Request $request, InventoryManager $service) {
        if ($service->transferMustangStack(Auth::user(), Mustang::visible()->where('id', $request->get('mustang_id'))->first(), UserItem::find($request->get('ids')), $request->get('quantities'), Auth::user())) {
            flash('Item transferred successfully.')->success();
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
     * @param App\Services\InventoryManager $service
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    private function postDelete(Request $request, InventoryManager $service) {
        if ($service->deleteStack(Auth::user(), UserItem::find($request->get('ids')), $request->get('quantities'), Auth::user())) {
            flash('Item deleted successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Sells an inventory stack.
     *
     * @param App\Services\InventoryManager $service
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    private function postResell(Request $request, InventoryManager $service) {
        if ($service->resellStack(Auth::user(), UserItem::find($request->get('ids')), $request->get('quantities'))) {
            flash('Item sold successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Acts on an item based on the item's tag.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    private function postAct(Request $request) {
        $stacks = UserItem::with('item')->find($request->get('ids'));
        if (!$stacks || !count($stacks)) {
            flash('Please tick an item in the list first.')->error();

            return redirect()->back();
        }
        $tag = $request->get('tag');
        $service = $stacks->first()->item->hasTag($tag) ? $stacks->first()->item->tag($tag)->service : null;
        if ($service && $service->act($stacks, Auth::user(), $request->all())) {
            flash('Item used successfully.')->success();
        } elseif (!$stacks->first()->item->hasTag($tag)) {
            flash('Invalid action selected.')->error();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }
}
