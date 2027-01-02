<?php

namespace App\Models\User;

use App\Models\Gallery\GallerySubmission;
use App\Models\Model;

class UserSettings extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'is_fto', 'submission_count', 'banned_at', 'ban_reason', 'birthday_setting',
        'deactivate_reason', 'deactivated_at', 'has_facility', 'herd_name',
        'facility_name', 'facility_submission_id', 'facility_opened_at', 'cooldowns_reset_at', 'breeding_slots_reset_at',
        'allow_likes', 'selected_mustang_id', 'hide_getting_started',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_settings';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'banned_at'               => 'datetime',
        'deactivated_at'          => 'datetime',
        'facility_opened_at'      => 'datetime',
        'cooldowns_reset_at'      => 'datetime',
        'breeding_slots_reset_at' => 'datetime',
    ];

    /**
     * The primary key of the model.
     *
     * @var string
     */
    public $primaryKey = 'user_id';

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * Get the user this set of settings belongs to.
     */
    public function user() {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the gallery piece linked to the user's Facility.
     */
    public function facilitySubmission() {
        return $this->belongsTo(GallerySubmission::class, 'facility_submission_id');
    }
}
