<?php

namespace App\Models\Story;

use App\Models\Model;

class StoryPoint extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'storyline_id', 'name', 'start',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_points';
}
