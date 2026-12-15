<?php

namespace App\Models\Mustang;

use App\Models\Model;
use App\Models\User\User;

class MustangBreeding extends Model {
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'mustang_breedings';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['user_id', 'sire_id', 'dam_id', 'items', 'geno_ids'];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'items'    => 'array',
        'geno_ids' => 'array',
    ];

    /**
     * Breedings are dated, to count each horse's slots for the month.
     *
     * @var bool
     */
    public $timestamps = true;

    /**
     * Get the user who bred them.
     */
    public function user() {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the sire.
     */
    public function sire() {
        return $this->belongsTo(Mustang::class, 'sire_id')->withTrashed();
    }

    /**
     * Get the dam.
     */
    public function dam() {
        return $this->belongsTo(Mustang::class, 'dam_id')->withTrashed();
    }

    /**
     * Get the Genos that were born.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getGenosAttribute() {
        return Mustang::withTrashed()->whereIn('id', $this->geno_ids ?? [])->get();
    }

    /**
     * Scope a query to breedings made this calendar month.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeThisMonth($query) {
        return $query->where('created_at', '>=', now()->startOfMonth());
    }
}
