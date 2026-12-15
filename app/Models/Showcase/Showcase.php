<?php

namespace App\Models\Showcase;

use App\Models\Item\Item;
use App\Models\Model;
use App\Models\User\User;

class Showcase extends Model {
    /*
    |--------------------------------------------------------------------------
    | Showcases (extension by CH3RVB and Newt)
    |--------------------------------------------------------------------------
    |
    | A member's display case for items from their inventory.
    |
    */

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['name', 'user_id', 'sort', 'has_image', 'description', 'parsed_description', 'is_active'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'showcases';

    /**
     * Validation rules for creating and updating.
     *
     * @var array
     */
    public static $rules = [
        'name'        => 'required|between:3,40',
        'description' => 'nullable|max:20000',
        'image'       => 'nullable|mimes:png,jpg,jpeg,gif,webp|max:2048',
    ];

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * All of the showcase's stock, including empty stacks.
     */
    public function stock() {
        return $this->hasMany(ShowcaseStock::class)->orderBy('id', 'DESC');
    }

    /**
     * Stock on display.
     */
    public function visibleStock() {
        return $this->hasMany(ShowcaseStock::class)->where('quantity', '>', 0)->where('is_visible', 1);
    }

    /**
     * The owner.
     */
    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Items on display, with their stock as the pivot.
     */
    public function displayStock() {
        return $this->belongsToMany(Item::class, 'showcase_stock')
            ->where('stock_type', 'Item')
            ->withPivot('item_id', 'quantity', 'id', 'is_visible')
            ->wherePivot('quantity', '>', 0)
            ->wherePivot('is_visible', 1);
    }

    /**********************************************************************************************

        SCOPES

    **********************************************************************************************/

    /**
     * Showcases the user can see: active ones of members who aren't banned, plus their own.
     * Staff who edit inventories see all of them.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param User|null                             $user
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeVisible($query, $user = null) {
        if ($user && $user->hasPower('edit_inventories')) {
            return $query;
        }

        return $query->where(function ($query) use ($user) {
            $query->where(fn ($q) => $q->where('is_active', 1)->whereRelation('user', 'is_banned', 0))
                ->when($user, fn ($q) => $q->orWhere('user_id', $user->id));
        });
    }

    /**********************************************************************************************

        ACCESSORS

    **********************************************************************************************/

    /**
     * Displays the showcase's name, linked to its page.
     *
     * @return string
     */
    public function getDisplayNameAttribute() {
        return (!$this->is_active ? '<i class="fas fa-eye-slash mr-1"></i>' : '').'<a href="'.$this->url.'" class="display-showcase">'.e($this->name).'</a>';
    }

    /**
     * @return string
     */
    public function getImageDirectoryAttribute() {
        return 'images/data/showcases';
    }

    /**
     * @return string
     */
    public function getShowcaseImageFileNameAttribute() {
        return $this->id.'-image.png';
    }

    /**
     * @return string
     */
    public function getShowcaseImagePathAttribute() {
        return public_path($this->imageDirectory);
    }

    /**
     * @return string|null
     */
    public function getShowcaseImageUrlAttribute() {
        if (!$this->has_image) {
            return null;
        }

        return asset($this->imageDirectory.'/'.$this->showcaseImageFileName);
    }

    /**
     * Gets the showcase's page URL.
     *
     * @return string
     */
    public function getUrlAttribute() {
        return url(__('showcase.showcases').'/'.__('showcase.showcase').'/'.$this->id);
    }

    /**
     * Gets the showcase's edit URL.
     *
     * @return string
     */
    public function getEditUrlAttribute() {
        return url(__('showcase.showcases').'/edit/'.$this->id);
    }

    /**
     * Gets the showcase's type for logs.
     *
     * @return string
     */
    public function getLogTypeAttribute() {
        return 'Showcase';
    }

    /**********************************************************************************************

        OTHER FUNCTIONS

    **********************************************************************************************/

    /**
     * Whether the user can edit the showcase: its owner, or staff who edit inventories.
     *
     * @param User|null $user
     *
     * @return bool
     */
    public function canEdit($user) {
        return $user && ($user->id == $this->user_id || $user->hasPower('edit_inventories'));
    }
}
