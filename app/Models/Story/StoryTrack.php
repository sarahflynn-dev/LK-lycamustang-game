<?php

namespace App\Models\Story;

use App\Models\Model;

class StoryTrack extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'type', 'name', 'credit', 'volume', 'file_hash', 'file_extension',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_tracks';

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Gets the name of the audio file.
     */
    public function getFileNameAttribute() {
        return $this->id.'-'.$this->file_hash.'.'.$this->file_extension;
    }

    /**
     * Gets the URL of the audio file.
     */
    public function getUrlAttribute() {
        return asset('audio/story/'.$this->fileName);
    }
}
