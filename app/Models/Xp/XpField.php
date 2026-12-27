<?php

namespace App\Models\Xp;

use App\Models\Model;

class XpField extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'key', 'name', 'is_shared', 'is_staff_only', 'sort',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'xp_fields';

    /**
     * Get the choices for the field, in the order staff put them.
     */
    public function options() {
        return $this->hasMany(XpOption::class)->orderBy('sort')->orderBy('id');
    }

    /**
     * Gets every field with its options.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function form() {
        return self::with('options')->orderBy('sort')->get();
    }
}
