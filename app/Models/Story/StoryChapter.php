<?php

namespace App\Models\Story;

use App\Models\Model;

class StoryChapter extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'storyline_id', 'name', 'sort',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_chapters';

    /**
     * Get the storyline.
     */
    public function storyline() {
        return $this->belongsTo(StoryStoryline::class, 'storyline_id');
    }

    /**
     * Get the routes in order. Players start on the first.
     */
    public function routes() {
        return $this->hasMany(StoryRoute::class, 'chapter_id')->orderBy('sort')->orderBy('id');
    }
}
