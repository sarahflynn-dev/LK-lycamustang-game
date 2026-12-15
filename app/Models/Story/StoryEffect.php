<?php

namespace App\Models\Story;

use App\Models\Model;

class StoryEffect extends Model {
    use HasStoryImage;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'type', 'motion', 'color', 'amount', 'speed', 'opacity', 'image_hash', 'image_extension',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_effects';
}
