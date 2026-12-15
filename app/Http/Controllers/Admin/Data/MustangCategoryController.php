<?php

namespace App\Http\Controllers\Admin\Data;

use App\Http\Controllers\Controller;
use App\Models\Mustang\MustangCategory;
use App\Models\Mustang\Sublist;
use App\Services\MustangCategoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MustangCategoryController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Admin / Mustang Category Controller
    |--------------------------------------------------------------------------
    |
    | Handles creation/editing of mustang categories.
    |
    */

    /**
     * Shows the mustang category index.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        return view('admin.mustangs.mustang_categories', [
            'categories' => MustangCategory::orderBy('sort', 'DESC')->get(),
        ]);
    }

    /**
     * Shows the create mustang category page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCreateMustangCategory() {
        return view('admin.mustangs.create_edit_mustang_category', [
            'category' => new MustangCategory,
            'sublists' => [0 => 'No Sublist'] + Sublist::orderBy('name', 'DESC')->pluck('name', 'id')->toArray(),
        ]);
    }

    /**
     * Shows the edit mustang category page.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditMustangCategory($id) {
        $category = MustangCategory::find($id);
        if (!$category) {
            abort(404);
        }

        return view('admin.mustangs.create_edit_mustang_category', [
            'category' => $category,
            'sublists' => [0 => 'No Sublist'] + Sublist::orderBy('name', 'DESC')->pluck('name', 'id')->toArray(),
        ]);
    }

    /**
     * Creates or edits a mustang category.
     *
     * @param App\Services\MustangCategoryService $service
     * @param int|null                            $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCreateEditMustangCategory(Request $request, MustangCategoryService $service, $id = null) {
        $id ? $request->validate(MustangCategory::$updateRules) : $request->validate(MustangCategory::$createRules);
        $data = $request->only([
            'code', 'name', 'description', 'image', 'remove_image', 'masterlist_sub_id', 'is_visible', 'lineage_restriction',
        ]);
        if ($id && $service->updateMustangCategory(MustangCategory::find($id), $data, Auth::user())) {
            flash('Category updated successfully.')->success();
        } elseif (!$id && $category = $service->createMustangCategory($data, Auth::user())) {
            flash('Category created successfully.')->success();

            return redirect()->to('admin/data/mustang-categories/edit/'.$category->id);
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Gets the mustang category deletion modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getDeleteMustangCategory($id) {
        $category = MustangCategory::find($id);

        return view('admin.mustangs._delete_mustang_category', [
            'category' => $category,
        ]);
    }

    /**
     * Deletes a mustang category.
     *
     * @param App\Services\MustangCategoryService $service
     * @param int                                 $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDeleteMustangCategory(Request $request, MustangCategoryService $service, $id) {
        if ($id && $service->deleteMustangCategory(MustangCategory::find($id), Auth::user())) {
            flash('Category deleted successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->to('admin/data/mustang-categories');
    }

    /**
     * Sorts mustang categories.
     *
     * @param App\Services\MustangCategoryService $service
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postSortMustangCategory(Request $request, MustangCategoryService $service) {
        if ($service->sortMustangCategory($request->get('sort'))) {
            flash('Category order updated successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }
}
