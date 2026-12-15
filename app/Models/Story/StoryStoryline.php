<?php

namespace App\Models\Story;

use App\Models\Model;
use App\Models\Prerequisite\HasPrerequisites;

class StoryStoryline extends Model {
    use HasPrerequisites, HasStoryImage;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'summary', 'description', 'parsed_description', 'image_hash', 'image_extension',
        'is_published', 'sort',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_storylines';

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Get the chapters in order.
     */
    public function chapters() {
        return $this->hasMany(StoryChapter::class, 'storyline_id')->orderBy('sort')->orderBy('id');
    }

    /**
     * Get the endings in order.
     */
    public function endings() {
        return $this->hasMany(StoryEnding::class, 'storyline_id')->orderBy('sort')->orderBy('id');
    }

    /**
     * Get the hidden points that choices can change.
     */
    public function points() {
        return $this->hasMany(StoryPoint::class, 'storyline_id')->orderBy('id');
    }

    /**
     * Get every playthrough.
     */
    public function playthroughs() {
        return $this->hasMany(StoryPlaythrough::class, 'storyline_id');
    }

    /**
     * Gets the URL of the storyline.
     */
    public function getUrlAttribute() {
        return url('story/'.$this->id);
    }

    /**
     * Gets the URL of the storyline in the admin panel.
     */
    public function getAdminUrlAttribute() {
        return url('admin/story/storylines/edit/'.$this->id);
    }
}
