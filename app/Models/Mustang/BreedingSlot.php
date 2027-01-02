<?php

namespace App\Models\Mustang;

use App\Models\Currency\Currency;
use App\Models\Model;
use App\Models\Trade;
use App\Models\User\User;

class BreedingSlot extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'mustang_id', 'holder_id', 'offered_by_id', 'offered_to_id', 'currency_id', 'price', 'trade_id',
        'breeding_id', 'counted_at', 'released_at',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'breeding_slots';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'counted_at'  => 'datetime',
        'released_at' => 'datetime',
    ];

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * Get the horse it's for.
     */
    public function mustang() {
        return $this->belongsTo(Mustang::class)->withTrashed();
    }

    /**
     * Get the user who has it.
     */
    public function holder() {
        return $this->belongsTo(User::class, 'holder_id');
    }

    /**
     * Get the user who's giving it away.
     */
    public function offeredBy() {
        return $this->belongsTo(User::class, 'offered_by_id');
    }

    /**
     * Get the user it's offered to.
     */
    public function offeredTo() {
        return $this->belongsTo(User::class, 'offered_to_id');
    }

    /**
     * Get the currency it's sold for.
     */
    public function currency() {
        return $this->belongsTo(Currency::class);
    }

    /**
     * Get the open trade it's in.
     */
    public function trade() {
        return $this->belongsTo(Trade::class);
    }

    /**********************************************************************************************

        SCOPES

    **********************************************************************************************/

    /**
     * Scope a query to slots that are still reserved: not used, and not freed again.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeReserved($query) {
        return $query->whereNull('breeding_id')->whereNull('released_at');
    }

    /**
     * Scope a query to slots a user can breed with now, oldest first.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param User                                  $user
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeUsableBy($query, $user) {
        return $query->reserved()->where('holder_id', $user->id)->whereNull('offered_to_id')->whereNull('trade_id')->orderBy('id');
    }

    /**********************************************************************************************

        ACCESSORS

    **********************************************************************************************/

    /**
     * Get the slot's asset type, for trades.
     *
     * @return string
     */
    public function getAssetTypeAttribute() {
        return 'breeding_slots';
    }

    /**
     * Get the slot's name, linked to its horse.
     *
     * @return string
     */
    public function getDisplayNameAttribute() {
        return 'Breeding slot for '.($this->mustang ? '<a href="'.$this->mustang->url.'/breeding-slots">'.e($this->mustang->fullName).'</a>' : 'a deleted mustang');
    }

    /**
     * Get the user giving it away: whoever has it, or the horse's owner.
     *
     * @return User|null
     */
    public function getGiverAttribute() {
        return $this->holder_id ? $this->holder : $this->offeredBy;
    }
}
