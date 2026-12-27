<?php

namespace App\Models\Xp;

use App\Models\Model;

class XpLog extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'character_type', 'character_id', 'gallery_submission_id', 'xp', 'staff_id',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'xp_logs';

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;
}
