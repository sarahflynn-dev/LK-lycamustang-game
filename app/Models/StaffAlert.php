<?php

namespace App\Models;

use App\Models\User\User;

/**
 * How a staff member hears about new approvals: by email, on their phone, or both.
 */
class StaffAlert extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id', 'email', 'is_phone', 'phone_topic', 'kinds', 'seen', 'last_error', 'retry_at',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'staff_alerts';

    /**
     * The primary key of the model.
     *
     * @var string
     */
    protected $primaryKey = 'user_id';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = ['kinds' => 'array', 'seen' => 'array', 'is_phone' => 'boolean', 'retry_at' => 'datetime'];

    /**
     * Whether the primary key counts up by itself.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Get the staff member.
     */
    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }
}
