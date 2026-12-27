<?php

namespace App\Models\Character;

use App\Facades\Settings;
use App\Models\Currency\Currency;
use App\Models\Model;
use App\Models\Traits\HasWorldHome;
use App\Models\Traits\HasXp;
use App\Models\Traits\Likeable;
use App\Models\Traits\WearsEquipment;
use App\Models\User\User;

class Character extends Model {
    use HasWorldHome, HasXp, Likeable, WearsEquipment;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id', 'character_category_id', 'name', 'image_hash', 'image_extension', 'artist',
        'description', 'parsed_description', 'sort', 'is_visible', 'is_public', 'bought_slots',
        'age', 'height', 'misc',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'characters';

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * World Expansion type (see HasWorldHome).
     *
     * @return string
     */
    public function worldType() {
        return 'handler';
    }

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * Get the user who owns the character.
     */
    public function user() {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the character's category.
     */
    public function category() {
        return $this->belongsTo(CharacterCategory::class, 'character_category_id');
    }

    /**********************************************************************************************

        SCOPES

    **********************************************************************************************/

    /**
     * Scope a query to the characters a user can see. Both staff and the owner can hide one.
     * Staff see hidden ones too, and so do their owners.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param User|null                             $user
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeVisible($query, $user = null) {
        if ($user && $user->hasPower('manage_mustangs')) {
            return $query;
        }

        return $query->where(function ($query) use ($user) {
            $query->where(fn ($query) => $query->where('is_visible', 1)->where('is_public', 1))
                ->when($user, fn ($query) => $query->orWhere('user_id', $user->id));
        });
    }

    /**********************************************************************************************

        ACCESSORS

    **********************************************************************************************/

    /**
     * Gets the file directory containing the model's image.
     *
     * @return string
     */
    public function getImageDirectoryAttribute() {
        return 'images/characters';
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
     * Gets the URL of the model's image.
     *
     * @return string|null
     */
    public function getImageUrlAttribute() {
        return $this->image_hash ? asset($this->imageDirectory.'/'.$this->imageFileName) : null;
    }

    /**
     * Gets the URL of the character's page.
     *
     * @return string
     */
    public function getUrlAttribute() {
        return url('handlers/'.$this->id);
    }

    /**
     * Gets a link to the character.
     *
     * @return string
     */
    public function getDisplayNameAttribute() {
        return '<a href="'.$this->url.'" class="display-character">'.e($this->name).'</a>';
    }

    /**
     * Gets why the character is hidden, or null if everyone can see it.
     *
     * @return string|null
     */
    public function getHiddenReasonAttribute() {
        if (!$this->is_visible) {
            return 'Hidden by staff';
        }

        return $this->is_public ? null : 'Hidden by its owner';
    }

    /**
     * Gets how many pieces of equipment the character has room for.
     *
     * @return int
     */
    public function getSlotsAttribute() {
        return min(Settings::get('apparel_free_slots') + $this->bought_slots, Settings::get('apparel_slot_limit'));
    }

    /**
     * Gets what the next slot costs, or null if the character has as many as allowed.
     * Each slot costs more than the last by the price of the first.
     *
     * @return int|null
     */
    public function getNextSlotPriceAttribute() {
        return $this->slots < Settings::get('apparel_slot_limit') ? Settings::get('apparel_slot_price') * ($this->bought_slots + 1) : null;
    }

    /**
     * Gets the currency slots are bought with.
     *
     * @return Currency|null
     */
    public static function slotCurrency() {
        return Currency::where('is_user_owned', 1)->find(Settings::get('apparel_slot_currency'));
    }

    /**********************************************************************************************

        OTHER FUNCTIONS

    **********************************************************************************************/

    /**
     * Checks whether a user may edit the character.
     *
     * @param User|null $user
     *
     * @return bool
     */
    public function canEdit($user) {
        return $user && ($this->user_id == $user->id || $user->hasPower('manage_mustangs'));
    }
}
