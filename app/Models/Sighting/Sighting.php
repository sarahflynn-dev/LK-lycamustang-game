<?php

namespace App\Models\Sighting;

use App\Models\Model;
use App\Models\Mustang\Mustang;
use App\Models\Rarity;
use App\Models\User\User;

class Sighting extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'rarity_id', 'description', 'image_hash', 'image_extension',
        'breed', 'sex', 'temperament', 'genotype', 'phenotype', 'anomaly',
        'status', 'released_at', 'user_id', 'caught_at', 'mustang_id', 'claim_by', 'warned_at',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'sightings';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'released_at' => 'datetime',
        'caught_at'   => 'datetime',
        'claim_by'    => 'datetime',
        'warned_at'   => 'datetime',
    ];

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * The stages a sighting goes through, as shown to staff.
     *
     * @var array
     */
    public static $statuses = [
        'pool'    => 'In the Pool',
        'active'  => 'In the Feed',
        'caught'  => 'Caught',
        'claimed' => 'Claimed',
    ];

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * Get how rare the mustang is.
     */
    public function rarity() {
        return $this->belongsTo(Rarity::class, 'rarity_id');
    }

    /**
     * Get the user who caught the mustang.
     */
    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the Geno or mustang created from this sighting.
     */
    public function mustang() {
        return $this->belongsTo(Mustang::class, 'mustang_id');
    }

    /**
     * Get the attempts made to catch the mustang.
     */
    public function attempts() {
        return $this->hasMany(SightingAttempt::class, 'sighting_id');
    }

    /**
     * Get the claims made on the mustang, newest first.
     */
    public function claims() {
        return $this->hasMany(SightingClaim::class, 'sighting_id')->orderByDesc('id');
    }

    /**
     * Get the claim waiting for staff approval, if any.
     */
    public function pendingClaim() {
        return $this->hasOne(SightingClaim::class, 'sighting_id')->where('status', 'pending');
    }

    /**********************************************************************************************

        SCOPES

    **********************************************************************************************/

    /**
     * Scope a query to only include sightings that can be chased, newest first.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeFeed($query) {
        return $query->with('rarity')->where('status', 'active')->orderByDesc('released_at')->orderByDesc('id');
    }

    /**********************************************************************************************

        ACCESSORS

    **********************************************************************************************/

    /**
     * Gets the display name of the sighting's rarity.
     *
     * @return string
     */
    public function getRarityNameAttribute() {
        return $this->rarity->name;
    }

    /**
     * Displays the rarity as a badge. Rarities without their own badge style use their color.
     *
     * @return string
     */
    public function getRarityBadgeAttribute() {
        $name = strtolower($this->rarityName);
        $style = in_array($name, ['common', 'rare', 'exceptional']) ? 'class="badge sighting-'.$name.'"' : 'class="badge badge-dark"'.($this->rarity->color ? ' style="background-color: #'.$this->rarity->color.';"' : '');

        return '<span '.$style.'>'.e($this->rarityName).'</span>';
    }

    /**
     * Gets the number of rolls in a row needed to catch the mustang.
     *
     * @return int
     */
    public function getRollsAttribute() {
        return $this->rarity->sighting_choices;
    }

    /**
     * Gets the file directory containing the model's image.
     *
     * @return string
     */
    public function getImageDirectoryAttribute() {
        return 'images/data/sightings';
    }

    /**
     * Gets the file name of the model's image.
     *
     * @return string
     */
    public function getImageFileNameAttribute() {
        return $this->id.'-'.$this->image_hash.'.'.$this->image_extension;
    }

    /**
     * Gets the path to the file directory containing the model's image.
     *
     * @return string
     */
    public function getImagePathAttribute() {
        return public_path($this->imageDirectory);
    }

    /**
     * Gets the URL of the model's image, or the Geno placeholder if it has none.
     *
     * @return string
     */
    public function getImageUrlAttribute() {
        return asset($this->image_hash ? $this->imageDirectory.'/'.$this->imageFileName : 'images/geno.png');
    }

    /**
     * Gets the URL of the sighting's page.
     *
     * @return string
     */
    public function getUrlAttribute() {
        return url('sightings/'.$this->id);
    }

    /**
     * Gets a link to the sighting.
     *
     * @return string
     */
    public function getDisplayNameAttribute() {
        return '<a href="'.$this->url.'">'.e($this->name).'</a>';
    }

    /**********************************************************************************************

        OTHER FUNCTIONS

    **********************************************************************************************/

    /**
     * Checks whether a user may see the mustang's breed, genes and other hidden details.
     *
     * @param User|null $user
     *
     * @return bool
     */
    public function canViewDetails($user) {
        if (!$user) {
            return false;
        }

        return $user->hasPower('manage_mustangs') || (in_array($this->status, ['caught', 'claimed']) && $this->user_id == $user->id);
    }
}
