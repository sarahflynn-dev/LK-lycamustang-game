<?php

namespace App\Models\Story;

use App\Models\Model;

class StorySprite extends Model {
    use HasStoryImage;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'sprite_set_id', 'name', 'image_hash', 'image_extension', 'is_default',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_sprites';

    /**
     * Get the set the sprite belongs to.
     */
    public function set() {
        return $this->belongsTo(StorySpriteSet::class, 'sprite_set_id');
    }
}
