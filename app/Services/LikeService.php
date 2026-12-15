<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class LikeService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Like Service (Likes extension by CH3RVB)
    |--------------------------------------------------------------------------
    |
    | Handles liking mustangs and handlers.
    |
    */

    /**
     * Likes a mustang or handler.
     *
     * @param \App\Models\Mustang\Mustang|\App\Models\Character\Character $likeable
     * @param \App\Models\User\User                                       $user
     *
     * @return bool
     */
    public function like($likeable, $user) {
        DB::beginTransaction();

        try {
            if (!$likeable->likesOpen) {
                throw new \Exception('This owner isn\'t accepting '.__('likes.likes').'.');
            }
            if ($user->id == $likeable->user_id) {
                throw new \Exception('You can\'t '.__('likes.like').' your own.');
            }
            // Lock the user's row so two quick clicks can't both count
            $user->newQuery()->whereKey($user->id)->lockForUpdate()->first();
            if (!$likeable->canBeLikedBy($user)) {
                throw new \Exception('You\'ve already '.__('likes.liked').' this'.(\App\Facades\Settings::get('likes_daily') ? ' today' : '').'.');
            }

            $likeable->likes()->create(['user_id' => $user->id]);

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }
}
