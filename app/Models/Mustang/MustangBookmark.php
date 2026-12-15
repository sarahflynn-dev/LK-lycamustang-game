<?php

namespace App\Models\Mustang;

use App\Models\Model;
use App\Models\User\User;

class MustangBookmark extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id', 'mustang_id', 'notify_on_trade_status', 'notify_on_gift_art_status', 'notify_on_gift_writing_status', 'notify_on_transfer', 'notify_on_image', 'comment',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'mustang_bookmarks';
    /**
     * Validation rules for creation.
     *
     * @var array
     */
    public static $createRules = [
        'mustang_id'   => 'required',
        'comment'      => 'string|nullable|max:500',
    ];

    /**
     * Validation rules for updating.
     *
     * @var array
     */
    public static $updateRules = [
        'comment' => 'string|nullable|max:500',
    ];

    /**********************************************************************************************

        SCOPES

    **********************************************************************************************/

    /**
     * Scope a query to only include visible mustangs.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeVisible($query) {
        return $query->whereHas('mustang', function ($query) {
            $query->where('is_visible', 1);
        });
    }

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * Get the mustang the record belongs to.
     */
    public function mustang() {
        return $this->belongsTo(Mustang::class);
    }

    /**
     * Get the user the record belongs to.
     */
    public function user() {
        return $this->belongsTo(User::class);
    }
}
