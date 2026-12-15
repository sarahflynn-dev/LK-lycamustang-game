<?php

namespace App\Models\CharacterCreator;

use App\Models\Model;

class LayerOption extends Model {
    /*
    |--------------------------------------------------------------------------
    | Character Creator Layer Option
    |--------------------------------------------------------------------------
    |
    | One choice in a group, such as one hairstyle. Made of its layers: white
    | colour layers members tint, optional white detail (marking) layers, and
    | one line layer on top.
    |
    */

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['name', 'description', 'parsed_description', 'sort', 'layer_group_id'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'character_creator_layer_option';

    /**
     * Validation rules for creating and updating.
     *
     * @var array
     */
    public static $rules = [
        'name'        => 'required|between:1,100',
        'description' => 'nullable|max:20000',
    ];

    /**
     * The group it belongs to.
     */
    public function layerGroup() {
        return $this->belongsTo(LayerGroup::class, 'layer_group_id');
    }

    /**
     * Its layers, bottom first.
     */
    public function layers() {
        return $this->hasMany(Layer::class, 'layer_option_id')->orderBy('sort')->orderBy('id');
    }

    /**
     * @return string
     */
    public function getEditUrlAttribute() {
        return url('admin/data/creators/layeroption/edit/'.$this->id);
    }
}
