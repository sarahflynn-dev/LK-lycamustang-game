<?php

namespace App\Http\Controllers\Admin\Data;

use App\Helpers\ListSort;
use App\Http\Controllers\Controller;
use App\Models\Currency\Currency;
use App\Models\Item\Item;
use App\Models\Item\ItemCategory;
use App\Models\Recipe\Recipe;
use App\Services\RecipeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RecipeController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Admin / Recipe Controller
    |--------------------------------------------------------------------------
    |
    | Handles creating and editing recipes (Crafting System extension).
    |
    */

    /**
     * Shows the recipe index.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex(Request $request) {
        $query = Recipe::query()->withCount('users');
        if ($request->get('name')) {
            $query->where('name', 'LIKE', '%'.$request->get('name').'%');
        }

        return view('admin.recipes.recipes', [
            'recipes' => ListSort::apply($query, 'alpha')->paginate(20)->appends($request->query()),
        ]);
    }

    /**
     * Shows the create recipe page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCreateRecipe() {
        return view('admin.recipes.create_edit_recipe', ['recipe' => new Recipe(['is_visible' => 1])] + $this->formData());
    }

    /**
     * Shows the edit recipe page.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditRecipe($id) {
        $recipe = Recipe::find($id);
        if (!$recipe) {
            abort(404);
        }

        return view('admin.recipes.create_edit_recipe', ['recipe' => $recipe] + $this->formData($recipe));
    }

    /**
     * Creates a recipe.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCreateRecipe(Request $request, RecipeService $service) {
        $request->validate(Recipe::$createRules);
        if ($recipe = $service->createRecipe($this->input($request), Auth::user())) {
            flash('Recipe created successfully.')->success();

            return redirect()->to('admin/data/recipes/edit/'.$recipe->id);
        }
        foreach ($service->errors()->getMessages()['error'] as $error) {
            flash($error)->error();
        }

        return redirect()->back()->withInput();
    }

    /**
     * Edits a recipe.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEditRecipe(Request $request, RecipeService $service, $id) {
        $recipe = Recipe::find($id);
        if (!$recipe) {
            abort(404);
        }
        $request->validate(Recipe::$updateRules);
        if ($service->updateRecipe($recipe, $this->input($request), Auth::user())) {
            flash('Recipe updated successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }

            return redirect()->back()->withInput();
        }

        return redirect()->back();
    }

    /**
     * Shows the delete recipe modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getDeleteRecipe(RecipeService $service, $id) {
        $recipe = Recipe::withCount('users')->find($id);

        return view('admin.recipes._delete_recipe', [
            'recipe'    => $recipe,
            'usedWhere' => $recipe ? $service->whereGiven($recipe) : null,
        ]);
    }

    /**
     * Deletes a recipe.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDeleteRecipe(RecipeService $service, $id) {
        $recipe = Recipe::find($id);
        if ($recipe && $service->deleteRecipe($recipe, Auth::user())) {
            flash('Recipe deleted successfully.')->success();

            return redirect()->to('admin/data/recipes');
        }
        foreach ($service->errors()->getMessages()['error'] ?? ['Recipe not found.'] as $error) {
            flash($error)->error();
        }

        return redirect()->back();
    }

    /**
     * Picks the form fields a recipe uses.
     *
     * @return array
     */
    private function input(Request $request) {
        return $request->only([
            'name', 'description', 'image', 'remove_image', 'needs_unlocking', 'is_visible',
            'ingredient_type', 'ingredient_data', 'ingredient_quantity',
            'rewardable_type', 'rewardable_id', 'quantity',
            'is_limited', 'limit_type', 'limit_id', 'limit_quantity',
        ]);
    }

    /**
     * Lists the choices the recipe form offers.
     *
     * @param Recipe|null $recipe
     *
     * @return array
     */
    private function formData($recipe = null) {
        return [
            'items'      => Item::orderBy('name')->pluck('name', 'id'),
            'categories' => ItemCategory::orderBy('name')->pluck('name', 'id'),
            'currencies' => Currency::where('is_user_owned', 1)->orderBy('name')->pluck('name', 'id'),
            'recipes'    => Recipe::when($recipe && $recipe->id, fn ($q) => $q->where('id', '!=', $recipe->id))->orderBy('name')->pluck('name', 'id'),
        ];
    }
}
