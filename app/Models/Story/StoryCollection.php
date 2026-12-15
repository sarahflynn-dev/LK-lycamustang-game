<?php

namespace App\Models\Story;

use App\Models\Model;

class StoryCollection extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id', 'page_id',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_collections';
}
