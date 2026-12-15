<?php

namespace App\Http\Controllers\Admin\Users;

use App\Http\Controllers\Controller;
use App\Models\Currency\Currency;
use App\Models\Item\Item;
use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangDesignUpdate;
use App\Models\Mustang\MustangItem;
use App\Models\Submission\Submission;
use App\Models\Trade;
use App\Models\User\User;
use App\Models\User\UserItem;
use App\Services\CurrencyManager;
use App\Services\InventoryManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GrantController extends Controller {
    /**
     * Show the currency grant page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getUserCurrency() {
        return view('admin.grants.user_currency', [
            'users'          => User::orderBy('id')->pluck('name', 'id'),
            'userCurrencies' => Currency::where('is_user_owned', 1)->orderBy('sort_user', 'DESC')->pluck('name', 'id'),
        ]);
    }

    /**
     * Grants or removes currency from multiple users.
     *
     * @param App\Services\CurrencyManager $service
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postUserCurrency(Request $request, CurrencyManager $service) {
        $data = $request->only(['names', 'currency_id', 'quantity', 'data']);
        if ($service->grantUserCurrencies($data, Auth::user())) {
            flash('Currency granted successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Show the item grant page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getItems() {
        return view('admin.grants.items', [
            'users' => User::orderBy('id')->pluck('name', 'id'),
            'items' => Item::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /**
     * Grants or removes items from multiple users.
     *
     * @param App\Services\InventoryManager $service
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postItems(Request $request, InventoryManager $service) {
        $data = $request->only(['names', 'item_ids', 'quantities', 'data', 'disallow_transfer', 'notes']);
        if ($service->grantItems($data, Auth::user())) {
            flash('Items granted successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Shows the recipe grant page (Crafting System extension).
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getRecipes() {
        return view('admin.grants.recipes', [
            'users'   => User::orderBy('id')->pluck('name', 'id'),
            'recipes' => \App\Models\Recipe\Recipe::where('needs_unlocking', 1)->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /**
     * Grants recipes to users (Crafting System extension).
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postRecipes(Request $request, \App\Services\RecipeService $service) {
        $given = $service->grantRecipes($request->only(['names', 'recipe_ids', 'data']), Auth::user());
        if ($given !== false) {
            flash($given ? 'Recipes granted successfully ('.$given.' newly unlocked).' : 'Everyone chosen already knew those recipes.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Show the item search page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getItemSearch(Request $request) {
        $item = Item::find($request->only(['item_id']))->first();

        if ($item) {
            // Gather all instances of this item
            $userItems = UserItem::where('item_id', $item->id)->where('count', '>', 0)->get();
            $mustangItems = MustangItem::where('item_id', $item->id)->where('count', '>', 0)->get();

            // Gather the users and mustangs that own them
            $users = User::whereIn('id', $userItems->pluck('user_id')->toArray())->orderBy('name', 'ASC')->get();
            $mustangs = Mustang::whereIn('id', $mustangItems->pluck('mustang_id')->toArray())->orderBy('slug', 'ASC')->get();

            // Gather hold locations
            $designUpdates = MustangDesignUpdate::whereIn('user_id', $userItems->pluck('user_id')->toArray())->whereNotNull('data')->get();
            $trades = Trade::whereIn('sender_id', $userItems->pluck('user_id')->toArray())->orWhereIn('recipient_id', $userItems->pluck('user_id')->toArray())->get();
            $submissions = Submission::whereIn('user_id', $userItems->pluck('user_id')->toArray())->whereNotNull('data')->get();
        }

        return view('admin.grants.item_search', [
            'item'           => $item ? $item : null,
            'items'          => Item::orderBy('name')->pluck('name', 'id'),
            'userItems'      => $item ? $userItems : null,
            'mustangItems'   => $item ? $mustangItems : null,
            'users'          => $item ? $users : null,
            'mustangs'       => $item ? $mustangs : null,
            'designUpdates'  => $item ? $designUpdates : null,
            'trades'         => $item ? $trades : null,
            'submissions'    => $item ? $submissions : null,
        ]);
    }
}
