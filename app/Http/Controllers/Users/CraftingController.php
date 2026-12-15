<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Models\Item\Item;
use App\Models\Recipe\Recipe;
use App\Models\User\UserCurrency;
use App\Services\RecipeManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CraftingController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Crafting Controller
    |--------------------------------------------------------------------------
    |
    | Lists the recipes a user can craft, and crafts them (Crafting System extension).
    |
    */

    /**
     * Shows the recipes the user knows.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex(RecipeManager $service) {
        $user = Auth::user();
        $recipes = Recipe::visible($user)->knownBy($user)->with('ingredients', 'limits')->orderBy('name')->get();
        $itemIds = $recipes->flatMap(fn ($recipe) => $recipe->ingredients->where('is_item', true)->flatMap(fn ($i) => $i->eligibleItemIds))->unique()->all();

        return view('home.crafting.index', [
            'recipes'  => $recipes,
            'free'     => $service->freeItems($user, $itemIds),
            'service'  => $service,
            'locked'   => Recipe::visible($user)->where('needs_unlocking', 1)->whereNotIn('id', $recipes->pluck('id'))->count(),
        ]);
    }

    /**
     * Shows the page for crafting a recipe.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCraft(Request $request, RecipeManager $service, $id) {
        $user = Auth::user();
        $recipe = Recipe::visible($user)->with('ingredients', 'limits')->find($id);
        if (!$recipe) {
            abort(404);
        }
        $times = max(1, min(RecipeManager::MAX_TIMES, (int) $request->get('times', 1)));
        $itemIds = $recipe->ingredients->where('is_item', true)->flatMap(fn ($i) => $i->eligibleItemIds)->unique()->all();
        $free = $service->freeItems($user, $itemIds);

        return view('home.crafting.craft', [
            'recipe'   => $recipe,
            'known'    => $recipe->isKnownBy($user),
            'missing'  => $service->missingRequirements($recipe, $user),
            'times'    => $times,
            'free'     => $free,
            'items'    => Item::whereIn('id', array_keys($free) ?: [0])->get()->keyBy('id'),
            'suggest'  => $service->suggest($recipe, $user, $times),
            'wallet'   => UserCurrency::where('user_id', $user->id)->pluck('quantity', 'currency_id')->all(),
        ]);
    }

    /**
     * Crafts a recipe.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCraft(Request $request, RecipeManager $service, $id) {
        $recipe = Recipe::visible(Auth::user())->find($id);
        if (!$recipe) {
            abort(404);
        }
        if ($rewards = $service->craftRecipe($recipe, Auth::user(), $request->get('times', 1), $request->get('use'))) {
            flash('Crafted! You received '.createRewardsString($rewards).'.')->success();

            return redirect()->to($recipe->craftUrl);
        }
        foreach ($service->errors()->getMessages()['error'] as $error) {
            flash($error)->error();
        }

        return redirect()->back()->withInput();
    }
}
