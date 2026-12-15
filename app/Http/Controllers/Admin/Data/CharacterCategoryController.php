<?php

namespace App\Http\Controllers\Admin\Data;

use App\Http\Controllers\Controller;
use App\Models\Character\CharacterCategory;
use App\Services\CharacterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CharacterCategoryController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Admin / Character Category Controller
    |--------------------------------------------------------------------------
    |
    | Handles creation/editing of categories for human characters.
    |
    */

    /**
     * Shows the category index.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        return view('admin.characters.categories', [
            'categories' => CharacterCategory::visible(Auth::user())->withCount('characters')->get(),
        ]);
    }

    /**
     * Shows the form for creating or editing a category.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCreateEdit($id = null) {
        return view('admin.characters.create_edit_category', [
            'category' => $id ? CharacterCategory::findOrFail($id) : new CharacterCategory(['is_visible' => 1]),
        ]);
    }

    /**
     * Creates or edits a category.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCreateEdit(Request $request, CharacterService $service, $id = null) {
        $category = $id ? CharacterCategory::findOrFail($id) : new CharacterCategory;
        $data = $request->validate([
            'name'        => ['required', 'string', 'between:2,100', Rule::unique('character_categories')->ignore($id)],
            'description' => 'nullable|string|max:20000',
            'is_visible'  => 'nullable',
        ]);

        if ($service->saveCategory($category, $data, Auth::user())) {
            flash('Category saved successfully.')->success();

            return redirect()->to('admin/data/character-categories');
        }

        return $this->backWithErrors($service);
    }

    /**
     * Deletes a category.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDelete(CharacterService $service, $id) {
        if ($service->deleteCategory(CharacterCategory::findOrFail($id), Auth::user())) {
            flash('Category deleted successfully.')->success();

            return redirect()->to('admin/data/character-categories');
        }

        return $this->backWithErrors($service);
    }

    /**
     * Changes the order of the categories.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postSort(Request $request, CharacterService $service) {
        $service->sortCategories($request->validate(['sort' => 'required|string'])['sort']);
        flash('Category order updated successfully.')->success();

        return redirect()->back();
    }

    /**
     * Returns to the form with the service's errors.
     *
     * @param CharacterService $service
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    private function backWithErrors($service) {
        foreach ($service->errors()->getMessages()['error'] as $error) {
            flash($error)->error();
        }

        return redirect()->back()->withInput();
    }
}
