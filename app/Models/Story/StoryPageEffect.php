<?php

namespace App\Models\Story;

use App\Models\Model;

class StoryPageEffect extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'page_id', 'effect_id', 'is_on',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_page_effects';

    /**
     * Get the effect.
     */
    public function effect() {
        return $this->belongsTo(StoryEffect::class, 'effect_id');
    }
}
