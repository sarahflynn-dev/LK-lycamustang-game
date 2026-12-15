<?php

namespace App\Models\Story;

use App\Models\Model;

class StoryEpisode extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'route_id', 'name', 'sort', 'is_published',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_episodes';

    /**
     * Get the route.
     */
    public function route() {
        return $this->belongsTo(StoryRoute::class, 'route_id');
    }

    /**
     * Get the pages in order.
     */
    public function pages() {
        return $this->hasMany(StoryPage::class, 'episode_id')->orderBy('sort')->orderBy('id');
    }

    /**
     * Gets the URL of the episode in the admin panel.
     */
    public function getAdminUrlAttribute() {
        return url('admin/story/episodes/edit/'.$this->id);
    }
}
