<?php

namespace App\Models\Recipe;

use App\Models\Model;
use App\Models\User\UserRecipe;

class Recipe extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'has_image', 'hash', 'needs_unlocking', 'is_visible', 'description', 'parsed_description', 'output', 'is_limited',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'recipes';

    /**
     * Validation rules for creation.
     *
     * @var array
     */
    public static $createRules = [
        'name'        => 'required|unique:recipes|between:2,191',
        'description' => 'nullable',
        'image'       => 'nullable|image|mimes:png|max:2048',
    ];

    /**
     * Validation rules for updating.
     *
     * @var array
     */
    public static $updateRules = [
        'name'        => 'required|between:2,191',
        'description' => 'nullable',
        'image'       => 'nullable|image|mimes:png|max:2048',
    ];

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * Get the recipe's ingredients.
     */
    public function ingredients() {
        return $this->hasMany(RecipeIngredient::class)->orderBy('id');
    }

    /**
     * Get the recipe's requirements.
     */
    public function limits() {
        return $this->hasMany(RecipeLimit::class)->orderBy('id');
    }

    /**
     * Get the users who have unlocked this recipe.
     */
    public function users() {
        return $this->belongsToMany(\App\Models\User\User::class, 'user_recipes')->withTimestamps();
    }

    /**********************************************************************************************

        SCOPES

    **********************************************************************************************/

    /**
     * Scope a query to recipes the user may see. Staff who edit data see hidden ones.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param mixed|null                            $user
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeVisible($query, $user = null) {
        if ($user && $user->hasPower('edit_data')) {
            return $query;
        }

        return $query->where('is_visible', 1);
    }

    /**
     * Scope a query to recipes the user can craft: ones everyone knows, and ones they've unlocked.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param \App\Models\User\User                 $user
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeKnownBy($query, $user) {
        return $query->where(function ($query) use ($user) {
            $query->where('needs_unlocking', 0)
                ->orWhereIn('id', UserRecipe::where('user_id', $user->id)->select('recipe_id'));
        });
    }

    /**********************************************************************************************

        ACCESSORS

    **********************************************************************************************/

    /**
     * Gets the URL of the recipe's encyclopedia page.
     *
     * @return string
     */
    public function getUrlAttribute() {
        return url('world/recipes/'.$this->id);
    }

    /**
     * Gets the URL of the page for crafting it.
     *
     * @return string
     */
    public function getCraftUrlAttribute() {
        return url('crafting/'.$this->id);
    }

    /**
     * Displays the recipe's name, linked to its encyclopedia page.
     *
     * @return string
     */
    public function getDisplayNameAttribute() {
        return '<a href="'.$this->url.'" class="display-recipe">'.e($this->name).'</a>';
    }

    /**
     * Gets the asset type for asset management.
     *
     * @return string
     */
    public function getAssetTypeAttribute() {
        return 'recipes';
    }

    /**
     * Gets the file directory containing the recipe's image.
     *
     * @return string
     */
    public function getImageDirectoryAttribute() {
        return 'images/data/recipes';
    }

    /**
     * Gets the file name of the recipe's image.
     *
     * @return string
     */
    public function getImageFileNameAttribute() {
        return $this->id.'-'.$this->hash.'-image.png';
    }

    /**
     * Gets the path to the file directory containing the recipe's image.
     *
     * @return string
     */
    public function getImagePathAttribute() {
        return public_path($this->imageDirectory);
    }

    /**
     * Gets the URL of the recipe's image.
     *
     * @return string|null
     */
    public function getImageUrlAttribute() {
        if (!$this->has_image) {
            return null;
        }

        return asset($this->imageDirectory.'/'.$this->imageFileName);
    }

    /**
     * Gets the recipe's rewards as an asset array.
     *
     * @return array
     */
    public function getRewardItemsAttribute() {
        return parseAssetData(json_decode($this->output ?? '', true) ?: []);
    }

    /**
     * Gets the recipe's rewards as rows for the loot select widget.
     *
     * @return array
     */
    public function getRewardsAttribute() {
        $rewards = [];
        foreach ($this->rewardItems as $type => $assets) {
            $class = getAssetModelString($type, false);
            foreach ($assets as $id => $asset) {
                $rewards[] = (object) [
                    'rewardable_type' => $class,
                    'rewardable_id'   => $id,
                    'quantity'        => $asset['quantity'],
                ];
            }
        }

        return $rewards;
    }

    /**********************************************************************************************

        OTHER FUNCTIONS

    **********************************************************************************************/

    /**
     * Checks whether a user knows this recipe (it needs no unlocking, or they've unlocked it).
     *
     * @param \App\Models\User\User|null $user
     *
     * @return bool
     */
    public function isKnownBy($user) {
        if (!$user) {
            return false;
        }

        return !$this->needs_unlocking || UserRecipe::where('user_id', $user->id)->where('recipe_id', $this->id)->exists();
    }
}
