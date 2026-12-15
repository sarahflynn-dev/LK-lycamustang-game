<?php

namespace App\Models\Story;

use App\Models\Model;

class StoryRoute extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'chapter_id', 'name', 'sort',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_routes';

    /**
     * Get the chapter.
     */
    public function chapter() {
        return $this->belongsTo(StoryChapter::class, 'chapter_id');
    }

    /**
     * Get the episodes in order.
     */
    public function episodes() {
        return $this->hasMany(StoryEpisode::class, 'route_id')->orderBy('sort')->orderBy('id');
    }

    /**
     * Get the rules for where the route leads.
     */
    public function exits() {
        return $this->hasMany(StoryExit::class, 'route_id')->orderBy('sort')->orderBy('id');
    }

    /**
     * Gets the route's name after its chapter's.
     */
    public function getFullNameAttribute() {
        return $this->chapter->name.' / '.$this->name;
    }

    /**
     * Gets the URL of the route in the admin panel.
     */
    public function getAdminUrlAttribute() {
        return url('admin/story/routes/edit/'.$this->id);
    }
}
