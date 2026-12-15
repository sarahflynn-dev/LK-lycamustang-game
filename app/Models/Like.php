<?php

namespace App\Models;

use App\Models\User\User;

class Like extends Model {
    /*
    |--------------------------------------------------------------------------
    | Likes (extension by CH3RVB)
    |--------------------------------------------------------------------------
    |
    | One like from a user on a mustang or a handler.
    |
    */

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id', 'likeable_type', 'likeable_id',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'likes';

    /**
     * Likes record when they were made (and only that).
     *
     * @var bool
     */
    public $timestamps = true;

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * The user who liked.
     */
    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The mustang or handler that was liked.
     */
    public function likeable() {
        return $this->morphTo();
    }

    public const UPDATED_AT = null;
}
