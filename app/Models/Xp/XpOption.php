<?php

namespace App\Models\Xp;

use App\Models\Model;

class XpOption extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'xp_field_id', 'name', 'xp', 'sort',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'xp_options';
}
