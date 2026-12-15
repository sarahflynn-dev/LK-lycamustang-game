<?php

namespace App\Models\Story;

use App\Models\Model;

class StoryEndingClaim extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id', 'ending_id', 'playthrough_id', 'rewards', 'created_at',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_ending_claims';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = ['rewards' => 'array', 'created_at' => 'datetime'];

    /**
     * Get the ending.
     */
    public function ending() {
        return $this->belongsTo(StoryEnding::class, 'ending_id');
    }
}
