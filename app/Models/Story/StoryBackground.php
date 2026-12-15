<?php

namespace App\Models\Story;

use App\Models\Model;

class StoryBackground extends Model {
    use HasStoryImage;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'credit', 'image_hash', 'image_extension',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_backgrounds';

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;
}
