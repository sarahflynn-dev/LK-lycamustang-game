<?php

namespace App\Models\Character;

use App\Models\Model;

class CharacterCategory extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'description', 'parsed_description', 'sort', 'is_visible',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'character_categories';

    /**
     * Get the characters in this category.
     */
    public function characters() {
        return $this->hasMany(Character::class, 'character_category_id');
    }

    /**
     * Scope a query to show only visible categories, in order.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param \App\Models\User\User|null            $user
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeVisible($query, $user = null) {
        if (!$user || !$user->hasPower('edit_data')) {
            $query->where('is_visible', 1);
        }

        return $query->orderBy('sort', 'DESC')->orderBy('name');
    }

    /**
     * Gets the URL of the handlers in this category.
     *
     * @return string
     */
    public function getUrlAttribute() {
        return url('handlers?category='.$this->id);
    }

    /**
     * Gets a link to the handlers in this category.
     *
     * @return string
     */
    public function getDisplayNameAttribute() {
        return '<a href="'.$this->url.'" class="display-category">'.e($this->name).'</a>';
    }
}
