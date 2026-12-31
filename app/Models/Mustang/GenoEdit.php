<?php

namespace App\Models\Mustang;

use App\Models\Model;
use App\Models\User\User;

class GenoEdit extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['mustang_id', 'user_id', 'item_id', 'item_name', 'old', 'new'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'geno_edits';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = ['old' => 'array', 'new' => 'array'];

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var bool
     */
    public $timestamps = true;

    /**
     * Get who made the change.
     */
    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }
}
