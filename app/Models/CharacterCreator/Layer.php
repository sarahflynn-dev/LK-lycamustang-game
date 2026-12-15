<?php

namespace App\Models\CharacterCreator;

use App\Models\Model;

class Layer extends Model {
    /*
    |--------------------------------------------------------------------------
    | Character Creator Layer
    |--------------------------------------------------------------------------
    |
    | One transparent image of an option.
    |
    */

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['name', 'sort', 'layer_option_id', 'image_hash', 'image_extension', 'type'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'character_creator_layer';

    /**
     * Validation rules for creating and updating.
     *
     * @var array
     */
    public static $rules = [
        'name'  => 'nullable|max:100',
        'type'  => 'required|in:color,detail,lines',
        'image' => 'nullable|mimes:png,gif|max:4096',
    ];

    /**
     * The option it belongs to.
     */
    public function layerOption() {
        return $this->belongsTo(LayerOption::class, 'layer_option_id');
    }

    /**
     * @return string
     */
    public function getImageDirectoryAttribute() {
        return 'images/data/character_creators/layers';
    }

    /**
     * @return string
     */
    public function getImagePathAttribute() {
        return public_path($this->imageDirectory);
    }

    /**
     * @return string
     */
    public function getImageFileNameAttribute() {
        return $this->id.'-'.$this->image_hash.'.'.$this->image_extension;
    }

    /**
     * Full path to the image file on disk.
     *
     * @return string|null
     */
    public function getImageFilePathAttribute() {
        return $this->image_hash ? $this->imagePath.'/'.$this->imageFileName : null;
    }

    /**
     * @return string|null
     */
    public function getImageUrlAttribute() {
        return $this->image_hash ? asset($this->imageDirectory.'/'.$this->imageFileName) : null;
    }

    /**
     * Layer types.
     *
     * @var array
     */
    public const TYPES = [
        'color'  => 'Colour (members pick its colour)',
        'detail' => 'Detail / marking (members pick one, and its colour)',
        'lines'  => 'Lines (always on top, one per option)',
    ];
}
