<?php

namespace App\Models\User;

use App\Models\Model;
use App\Models\Recipe\Recipe;

class UserRecipe extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id', 'recipe_id',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_recipes';

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Get the user who unlocked the recipe.
     */
    public function user() {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the recipe.
     */
    public function recipe() {
        return $this->belongsTo(Recipe::class);
    }
}
