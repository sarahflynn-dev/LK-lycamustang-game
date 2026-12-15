<?php

namespace App\Models\Story;

use App\Models\Model;
use App\Models\User\User;

class StoryPlaythrough extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id', 'storyline_id', 'status', 'version', 'page_id', 'waiting_type', 'waiting_id', 'music_id',
        'effects', 'points', 'ending_id', 'completed_at',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_playthroughs';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = ['effects' => 'array', 'points' => 'array', 'completed_at' => 'datetime'];

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Get the player.
     */
    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the storyline.
     */
    public function storyline() {
        return $this->belongsTo(StoryStoryline::class, 'storyline_id');
    }

    /**
     * Get the current page.
     */
    public function page() {
        return $this->belongsTo(StoryPage::class, 'page_id');
    }

    /**
     * Get the ending that was reached.
     */
    public function ending() {
        return $this->belongsTo(StoryEnding::class, 'ending_id');
    }

    /**
     * Get what the player has read.
     */
    public function steps() {
        return $this->hasMany(StoryStep::class, 'playthrough_id')->orderBy('id');
    }
}
