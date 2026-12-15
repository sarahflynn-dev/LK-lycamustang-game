<?php

namespace App\Models\Story;

use App\Models\Model;

class StoryEnding extends Model {
    use HasStoryImage;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'storyline_id', 'name', 'description', 'image_hash', 'image_extension', 'sort',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_endings';

    /**
     * Get the storyline.
     */
    public function storyline() {
        return $this->belongsTo(StoryStoryline::class, 'storyline_id');
    }

    /**
     * Get the rewards.
     */
    public function rewards() {
        return $this->hasMany(StoryEndingReward::class, 'ending_id');
    }

    /**
     * Get the players who have claimed the rewards.
     */
    public function claims() {
        return $this->hasMany(StoryEndingClaim::class, 'ending_id');
    }

    /**
     * Gets the URL of the ending in the admin panel.
     */
    public function getAdminUrlAttribute() {
        return url('admin/story/endings/edit/'.$this->id);
    }
}
