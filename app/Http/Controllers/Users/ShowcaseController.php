<?php

namespace App\Http\Controllers\Users;

use App\Facades\Settings;
use App\Http\Controllers\Controller;
use App\Models\Item\Item;
use App\Models\Item\ItemCategory;
use App\Models\Showcase\Showcase;
use App\Models\Showcase\ShowcaseStock;
use App\Models\User\UserItem;
use App\Services\ShowcaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ShowcaseController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | User / Showcase Controller (Showcases extension by CH3RVB and Newt)
    |--------------------------------------------------------------------------
    |
    | Handles members' own showcases and stocking them.
    |
    */

    /**
     * Shows the user's showcases.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getUserIndex() {
        return view('home.showcases.my_showcases', [
            'showcases' => Showcase::where('user_id', Auth::user()->id)->orderBy('sort', 'DESC')->get(),
            'limit'     => (int) Settings::get('user_showcase_limit'),
        ]);
    }

    /**
     * Shows the create showcase page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCreateShowcase() {
        return view('home.showcases.create_edit_showcase', [
            'showcase' => new Showcase,
        ]);
    }

    /**
     * Shows the edit showcase page.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditShowcase($id) {
        $showcase = $this->findEditable($id);

        return view('home.showcases.create_edit_showcase', [
            'showcase' => $showcase,
            'stocks'   => ShowcaseStock::with('item')->where('showcase_id', $showcase->id)->where('quantity', '>', 0)->orderBy('id', 'DESC')->paginate(30),
        ]);
    }

    /**
     * Creates or edits a showcase.
     *
     * @param int|null $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCreateEditShowcase(Request $request, ShowcaseService $service, $id = null) {
        $request->validate(Showcase::$rules);
        $data = $request->only(['name', 'description', 'image', 'remove_image', 'is_active']);

        if ($id && $service->updateShowcase($this->findEditable($id), $data, Auth::user())) {
            flash(ucfirst(__('showcase.showcase')).' updated successfully.')->success();
        } elseif (!$id && $showcase = $service->createShowcase($data, Auth::user())) {
            flash(ucfirst(__('showcase.showcase')).' created. Add items to it from your inventory.')->success();

            return redirect()->to($showcase->editUrl);
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Gets the delete showcase modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getDeleteShowcase($id) {
        return view('home.showcases._delete_showcase', [
            'showcase' => $this->findEditable($id),
        ]);
    }

    /**
     * Deletes a showcase.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDeleteShowcase(ShowcaseService $service, $id) {
        if ($service->deleteShowcase($this->findEditable($id), Auth::user())) {
            flash(ucfirst(__('showcase.showcase')).' deleted. Anything in it is back in the inventory.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }

            return redirect()->back();
        }

        return redirect()->to(__('showcase.showcases'));
    }

    /**
     * Sorts the user's showcases.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postSortShowcase(Request $request, ShowcaseService $service) {
        if ($service->sortShowcases($request->get('sort'), Auth::user())) {
            flash(ucfirst(__('showcase.showcase')).' order updated successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Updates which items are on display and returns items to the inventory.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postEditStock(Request $request, ShowcaseService $service, $id) {
        if ($service->editStock($request->only(['stock_id', 'quantity', 'is_visible']), $this->findEditable($id), Auth::user())) {
            flash('Items updated successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Shows the page for adding inventory items to a showcase.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getStockFromInventory(Request $request) {
        $showcases = Showcase::where('user_id', Auth::user()->id)->orderBy('sort', 'DESC')->pluck('name', 'id');

        return view('home.quickstock_showcase', [
            'user'             => Auth::user(),
            'item_filter'      => Item::orderBy('name')->released()->get()->keyBy('id'),
            'items'            => Item::orderBy('name')->released()->pluck('name', 'id'),
            'inventory'        => UserItem::with('item')->whereNull('deleted_at')->where('count', '>', 0)->where('user_id', Auth::user()->id)->get(),
            'page'             => 'quickstock-showcase',
            'categories'       => ItemCategory::orderBy('sort', 'DESC')->get(),
            'showcaseOptions'  => $showcases,
            'selectedShowcase' => $showcases->has($request->get('showcase')) ? (int) $request->get('showcase') : null,
        ]);
    }

    /**
     * Adds inventory items to a showcase.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postStockFromInventory(Request $request, ShowcaseService $service) {
        $showcase = Showcase::where('user_id', Auth::user()->id)->find($request->get('showcase_id'));
        if ($service->stockShowcase($request->only(['stack_id', 'stack_quantity']), Auth::user(), $showcase)) {
            flash('Items added to '.e($showcase->name).'.')->success();

            return redirect()->to($showcase->editUrl);
        }
        foreach ($service->errors()->getMessages()['error'] as $error) {
            flash($error)->error();
        }

        return redirect()->back()->withInput();
    }

    /**
     * Finds a showcase the user can edit, or 404s.
     *
     * @param int $id
     *
     * @return Showcase
     */
    private function findEditable($id) {
        $showcase = Showcase::find($id);
        if (!$showcase || !$showcase->canEdit(Auth::user())) {
            abort(404);
        }

        return $showcase;
    }
}
