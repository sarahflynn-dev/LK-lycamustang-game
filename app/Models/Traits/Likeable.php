<?php

namespace App\Models\Traits;

use App\Facades\Settings;
use App\Models\Like;
use Illuminate\Support\Facades\DB;

/**
 * Lets users like a mustang or a handler (Likes extension by CH3RVB).
 *
 * Site setting "likes_daily": 1 lets each user like again every day and every
 * like counts; 0 lets each user like once and the total is the number of users.
 */
trait Likeable {
    /**
     * All of the likes.
     */
    public function likes() {
        return $this->morphMany(Like::class, 'likeable');
    }

    /**
     * Adds a like_total column to the query.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeWithLikeTotal($query) {
        if (Settings::get('likes_daily')) {
            return $query->withCount('likes as like_total');
        }

        return $query->withCount(['likes as like_total' => fn ($q) => $q->select(DB::raw('count(distinct user_id)'))]);
    }

    /**
     * How many times this has been liked.
     *
     * @return int
     */
    public function getLikeTotalAttribute() {
        if (array_key_exists('like_total', $this->attributes)) {
            return (int) $this->attributes['like_total'];
        }

        return Settings::get('likes_daily') ? $this->likes()->count() : $this->likes()->distinct()->count('user_id');
    }

    /**
     * Whether the owner takes likes. It needs an owner on the site who hasn't turned them off.
     *
     * @return bool
     */
    public function getLikesOpenAttribute() {
        return $this->user && $this->user->settings && $this->user->settings->allow_likes;
    }

    /**
     * Whether the user can like this right now.
     *
     * @param \App\Models\User\User|null $user
     *
     * @return bool
     */
    public function canBeLikedBy($user) {
        if (!$user || !$this->likesOpen || $user->id == $this->user_id) {
            return false;
        }
        $likes = $this->likes()->where('user_id', $user->id);
        if (Settings::get('likes_daily')) {
            $likes->where('created_at', '>=', now()->startOfDay());
        }

        return !$likes->exists();
    }
}
