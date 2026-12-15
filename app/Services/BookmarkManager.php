<?php

namespace App\Services;

use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangBookmark;
use Illuminate\Support\Facades\DB;

class BookmarkManager extends Service {
    /*
    |--------------------------------------------------------------------------
    | Bookmark Manager
    |--------------------------------------------------------------------------
    |
    | Handles creation, modification and usage of mustang bookmarks.
    |
    */

    /**
     * Create a bookmark.
     *
     * @param array                 $data
     * @param \App\Models\User\User $user
     *
     * @return bool|MustangBookmark
     */
    public function createBookmark($data, $user) {
        DB::beginTransaction();

        try {
            if (!isset($data['mustang_id'])) {
                throw new \Exception('Invalid mustang selected.');
            }

            $mustang = Mustang::where('id', $data['mustang_id'])->visible()->first();
            if (!$mustang) {
                throw new \Exception('Invalid mustang selected.');
            }

            if ($user->hasBookmarked($mustang)) {
                throw new \Exception('You have already bookmarked this mustang.');
            }

            $bookmark = MustangBookmark::create([
                'mustang_id'                    => $mustang->id,
                'user_id'                       => $user->id,
                'sort'                          => 0,
                'notify_on_trade_status'        => $data['notify_on_trade_status'] ?? 0,
                'notify_on_gift_art_status'     => $data['notify_on_gift_art_status'] ?? 0,
                'notify_on_gift_writing_status' => $data['notify_on_gift_writing_status'] ?? 0,
                'notify_on_transfer'            => $data['notify_on_transfer'] ?? 0,
                'notify_on_image'               => $data['notify_on_image'] ?? 0,
                'comment'                       => $data['comment'],
            ]);

            return $this->commitReturn($bookmark);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Update a bookmark.
     *
     * @param array                 $data
     * @param \App\Models\User\User $user
     *
     * @return bool|MustangBookmark
     */
    public function updateBookmark($data, $user) {
        DB::beginTransaction();

        try {
            if (!isset($data['bookmark_id'])) {
                throw new \Exception('Invalid bookmark selected.');
            }
            $bookmark = MustangBookmark::with('mustang')->where('id', $data['bookmark_id'])->visible()->where('user_id', $user->id)->first();
            if (!$bookmark || !$bookmark->mustang->is_visible) {
                throw new \Exception('Invalid bookmark selected.');
            }

            $bookmark->update([
                'notify_on_trade_status'        => $data['notify_on_trade_status'] ?? 0,
                'notify_on_gift_art_status'     => $data['notify_on_gift_art_status'] ?? 0,
                'notify_on_gift_writing_status' => $data['notify_on_gift_writing_status'] ?? 0,
                'notify_on_transfer'            => $data['notify_on_transfer'] ?? 0,
                'notify_on_image'               => $data['notify_on_image'] ?? 0,
                'comment'                       => $data['comment'],
            ]);

            return $this->commitReturn($bookmark);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Delete a bookmark.
     *
     * @param array                 $data
     * @param \App\Models\User\User $user
     *
     * @return bool
     */
    public function deleteBookmark($data, $user) {
        DB::beginTransaction();

        try {
            if (!isset($data['bookmark_id'])) {
                throw new \Exception('Invalid bookmark selected.');
            }
            $bookmark = MustangBookmark::with('mustang')->where('id', $data['bookmark_id'])->visible()->where('user_id', $user->id)->first();
            if (!$bookmark || !$bookmark->mustang->is_visible) {
                throw new \Exception('Invalid bookmark selected.');
            }

            $bookmark->delete();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes bookmarks associated with a mustang.
     * For use when a mustang is deleted.
     *
     * @param Mustang $mustang
     *
     * @return bool
     */
    public function deleteBookmarks($mustang) {
        DB::beginTransaction();

        try {
            MustangBookmark::where('mustang_id', $mustang->id)->delete();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }
}
