<?php

namespace App\Models\CharacterCreator;

use App\Models\Model;
use App\Models\User\User;

class CreatorResult extends Model {
    /*
    |--------------------------------------------------------------------------
    | Character Creator Result
    |--------------------------------------------------------------------------
    |
    | A finished picture a member made, which they can download or use on one
    | of their characters.
    |
    */

    /**
     * How many pictures each member keeps. Older ones are deleted.
     */
    public const KEEP = 20;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['user_id', 'character_creator_id', 'hash', 'created_at'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'character_creator_results';

    /**
     * @var array
     */
    protected $casts = [
        'created_at' => 'datetime',
    ];

    /**
     * Who made it.
     */
    public function user() {
        return $this->belongsTo(User::class);
    }

    /**
     * The creator it was made with.
     */
    public function creator() {
        return $this->belongsTo(CharacterCreator::class, 'character_creator_id');
    }

    /**
     * @return string
     */
    public function getImageDirectoryAttribute() {
        return 'images/data/character_creators/results';
    }

    /**
     * @return string
     */
    public function getImageFilePathAttribute() {
        return public_path($this->imageDirectory.'/'.$this->id.'-'.$this->hash.'.png');
    }

    /**
     * @return string
     */
    public function getImageUrlAttribute() {
        return asset($this->imageDirectory.'/'.$this->id.'-'.$this->hash.'.png');
    }

    /**
     * A short label for lists.
     *
     * @return string
     */
    public function getLabelAttribute() {
        return ($this->creator ? $this->creator->name : 'Character Creator').', '.$this->created_at->format('j M Y, H:i');
    }
}
