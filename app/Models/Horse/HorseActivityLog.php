<?php

namespace App\Models\Horse;

use App\Models\Model;

/**
 * Something a horse did, or was done for it. Daily limits count these.
 */
class HorseActivityLog extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'mustang_id', 'user_id', 'type', 'action', 'amount', 'item_id', 'day',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'horse_activity_logs';

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;
}
