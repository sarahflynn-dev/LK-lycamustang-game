<?php

namespace App\Models\Story;

use App\Models\Character\Character;
use App\Models\Model;

class StorySpriteSet extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'character_id', 'name', 'color',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_sprite_sets';

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Get the human character the set belongs to.
     */
    public function character() {
        return $this->belongsTo(Character::class, 'character_id');
    }

    /**
     * Get the sprites, with the default first.
     */
    public function sprites() {
        return $this->hasMany(StorySprite::class, 'sprite_set_id')->orderByDesc('is_default')->orderBy('name');
    }

    /**
     * Gets the URL of the set in the admin panel.
     */
    public function getAdminUrlAttribute() {
        return url('admin/story/sprite-sets/edit/'.$this->id);
    }
}
