<?php

namespace App\Models\Story;

use App\Models\Model;

class StoryExit extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'route_id', 'sort', 'point_id', 'operator', 'value', 'target_type', 'target_id',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_exits';

    /**
     * Get the route.
     */
    public function route() {
        return $this->belongsTo(StoryRoute::class, 'route_id');
    }
}
