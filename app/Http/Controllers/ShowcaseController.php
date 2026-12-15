<?php

namespace App\Http\Controllers;

use App\Models\Item\ItemCategory;
use App\Models\Showcase\Showcase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ShowcaseController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Showcase Controller (Showcases extension by CH3RVB and Newt)
    |--------------------------------------------------------------------------
    |
    | Handles browsing showcases.
    |
    */

    /**
     * Shows all showcases.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex(Request $request) {
        $data = $request->validate([
            'name' => 'nullable|string|max:100',
            'sort' => 'nullable|in:alpha,alpha-reverse,newest,oldest',
        ]);
        $query = Showcase::visible(Auth::user())->with('user')->withSum('visibleStock', 'quantity')
            ->when($data['name'] ?? null, fn ($q, $name) => $q->where('name', 'LIKE', '%'.$name.'%'));

        match ($data['sort'] ?? 'newest') {
            'alpha'         => $query->orderBy('name'),
            'alpha-reverse' => $query->orderBy('name', 'DESC'),
            'oldest'        => $query->orderBy('id'),
            default         => $query->orderBy('id', 'DESC'),
        };

        return view('home.showcases.index_showcase', [
            'showcases' => $query->paginate(30)->appends($request->query()),
        ]);
    }

    /**
     * Shows a showcase.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getShowcase($id) {
        $showcase = Showcase::visible(Auth::user())->with('user')->findOrFail($id);
        $categories = ItemCategory::orderBy('sort', 'DESC')->get();
        $items = $showcase->displayStock()->orderBy('name')->get()
            ->sortBy(fn ($item) => $categories->search(fn ($c) => $c->id == $item->item_category_id) === false ? PHP_INT_MAX : $categories->search(fn ($c) => $c->id == $item->item_category_id))
            ->groupBy('item_category_id');

        return view('home.showcases.showcase', [
            'showcase'   => $showcase,
            'categories' => $categories->keyBy('id'),
            'items'      => $items,
        ]);
    }
}
