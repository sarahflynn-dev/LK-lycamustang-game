<?php

namespace App\Models\User;

use App\Models\Model;
use App\Models\Recipe\Recipe;

class UserRecipeLog extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'recipe_id', 'log', 'log_type', 'data', 'sender_id', 'recipient_id',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_recipes_log';

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Get the user who gave the recipe.
     */
    public function sender() {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * Get the user who received the recipe.
     */
    public function recipient() {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    /**
     * Get the recipe.
     */
    public function recipe() {
        return $this->belongsTo(Recipe::class);
    }
}
