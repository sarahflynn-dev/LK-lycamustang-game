<?php

namespace App\Models\Story;

use App\Models\Model;

class StoryStep extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'playthrough_id', 'page_id', 'speaker', 'color', 'text', 'action', 'is_collected',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_steps';
}
