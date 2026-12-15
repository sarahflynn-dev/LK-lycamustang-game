<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Models\Mustang\MustangBookmark;
use App\Services\BookmarkManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BookmarkController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Bookmark Controller
    |--------------------------------------------------------------------------
    |
    | Handles the user's mustang bookmarks.
    |
    */

    /**
     * Shows the bookmarks page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getBookmarks(Request $request) {
        $query = MustangBookmark::join('mustangs', 'mustang_bookmarks.mustang_id', '=', 'mustangs.id')
            ->join('mustang_images', 'mustangs.mustang_image_id', '=', 'mustang_images.id')
            ->with('mustang.image')->with('mustang.user')->visible()
            ->where('mustang_bookmarks.user_id', Auth::user()->id);

        switch ($request->get('sort')) {
            case 'number_desc':
                $query->orderBy('mustangs.number', 'DESC');
                break;
            case 'number_asc':
                $query->orderBy('mustangs.number', 'ASC');
                break;
            case 'id_desc':
                $query->orderBy('mustangs.id', 'DESC');
                break;
            case 'id_asc':
                $query->orderBy('mustangs.id', 'ASC');
                break;
            case 'sale_value_desc':
                $query->orderBy('mustangs.sale_value', 'DESC');
                break;
            case 'sale_value_asc':
                $query->orderBy('mustangs.sale_value', 'ASC');
                break;
            case 'species_asc':
                $query->orderBy('mustang_images.species_id', 'ASC');
                break;
            case 'species_desc':
                $query->orderBy('mustang_images.species_id', 'DESC');
                break;
            case 'trade_asc':
                $query->orderBy('mustangs.is_trading', 'ASC');
                break;
            case 'trade_desc':
                $query->orderBy('mustangs.is_trading', 'DESC');
                break;
            case 'gift_art_asc':
                $query->orderBy('mustangs.is_gift_art_allowed', 'ASC');
                break;
            case 'gift_art_desc':
                $query->orderBy('mustangs.is_gift_art_allowed', 'DESC');
                break;
            case 'gift_write_asc':
                $query->orderBy('mustangs.is_gift_writing_allowed', 'ASC');
                break;
            case 'gift_write_desc':
                $query->orderBy('mustangs.is_gift_writing_allowed', 'DESC');
                break;
            default:
                $query->orderBy('mustangs.number', 'DESC');
        }

        return view('account.bookmarks', [
            'bookmarks' => $query->paginate(20)->appends($request->query()),
        ]);
    }

    /**
     * Gets the bookmark creation modal.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getCreateBookmark() {
        return view('account.bookmarks._create_edit_bookmark', [
            'bookmark' => new MustangBookmark,
        ]);
    }

    /**
     * Gets the bookmark editing modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getEditBookmark($id) {
        $bookmark = MustangBookmark::with('mustang')->where('id', $id)->where('user_id', Auth::user()->id)->first();
        if (!$bookmark) {
            abort(404);
        }

        return view('account.bookmarks._create_edit_bookmark', [
            'bookmark' => $bookmark,
        ]);
    }

    /**
     * Creates or edits a bookmark.
     *
     * @param App\Services\BookmarkManager $service
     * @param int|null                     $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCreateEditBookmark(Request $request, BookmarkManager $service, $id = null) {
        $id ? $request->validate(MustangBookmark::$updateRules) : $request->validate(MustangBookmark::$createRules);
        $data = $request->only([
            'mustang_id', 'notify_on_trade_status', 'notify_on_gift_art_status', 'notify_on_gift_writing_status', 'notify_on_transfer', 'notify_on_image', 'comment',
        ]);
        if ($id && $service->updateBookmark($data + ['bookmark_id' => $id], Auth::user())) {
            flash('Bookmark updated successfully.')->success();
        } elseif (!$id && $bookmark = $service->createBookmark($data, Auth::user())) {
            flash('Bookmark created successfully.')->success();

            return redirect()->back();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }

    /**
     * Gets the bookmark deletion modal.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getDeleteBookmark($id) {
        $bookmark = MustangBookmark::with('mustang')->where('id', $id)->where('user_id', Auth::user()->id)->first();
        if (!$bookmark) {
            abort(404);
        }

        return view('account.bookmarks._delete_bookmark', [
            'bookmark' => $bookmark,
        ]);
    }

    /**
     * Deletes a bookmark.
     *
     * @param App\Services\BookmarkManager $service
     * @param int                          $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDeleteBookmark(Request $request, BookmarkManager $service, $id) {
        if ($id && $service->deleteBookmark(['bookmark_id' => $id], Auth::user())) {
            flash('Bookmark deleted successfully.')->success();
        } else {
            foreach ($service->errors()->getMessages()['error'] as $error) {
                flash($error)->error();
            }
        }

        return redirect()->back();
    }
}
