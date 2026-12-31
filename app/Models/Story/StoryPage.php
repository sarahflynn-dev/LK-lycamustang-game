<?php

namespace App\Models\Story;

use App\Models\Model;

class StoryPage extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'episode_id', 'sort', 'background_id', 'speaker', 'text', 'music_action', 'music_id', 'sound_id',
        'collect_type', 'collect_id', 'collect_quantity', 'collect_once', 'art_prompt',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_pages';

    /**
     * Get the episode.
     */
    public function episode() {
        return $this->belongsTo(StoryEpisode::class, 'episode_id');
    }

    /**
     * Get the background.
     */
    public function background() {
        return $this->belongsTo(StoryBackground::class, 'background_id');
    }

    /**
     * Get the track that begins on this page.
     */
    public function music() {
        return $this->belongsTo(StoryTrack::class, 'music_id');
    }

    /**
     * Get the sound played on this page.
     */
    public function sound() {
        return $this->belongsTo(StoryTrack::class, 'sound_id');
    }

    /**
     * Get the sprites on this page.
     */
    public function sprites() {
        return $this->hasMany(StoryPageSprite::class, 'page_id');
    }

    /**
     * Get the effects turned on or off on this page.
     */
    public function effects() {
        return $this->hasMany(StoryPageEffect::class, 'page_id');
    }

    /**
     * Get the choices in order.
     */
    public function choices() {
        return $this->hasMany(StoryChoice::class, 'page_id')->orderBy('sort')->orderBy('id');
    }

    /**
     * Gets the URL of the page in the admin panel.
     */
    public function getAdminUrlAttribute() {
        return url('admin/story/pages/edit/'.$this->id);
    }
}
