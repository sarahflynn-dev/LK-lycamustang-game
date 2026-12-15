<?php

namespace App\Models\Story;

use App\Models\Model;

class StoryPageSprite extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'page_id', 'position', 'sprite_id', 'animation', 'is_flipped',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_page_sprites';

    /**
     * Get the sprite.
     */
    public function sprite() {
        return $this->belongsTo(StorySprite::class, 'sprite_id');
    }
}
