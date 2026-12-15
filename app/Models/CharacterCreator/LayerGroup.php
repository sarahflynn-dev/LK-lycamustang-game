<?php

namespace App\Models\CharacterCreator;

use App\Models\Model;

class LayerGroup extends Model {
    /*
    |--------------------------------------------------------------------------
    | Character Creator Layer Group
    |--------------------------------------------------------------------------
    |
    | One part of the picture, such as hair or a shirt. Members choose one of
    | its options (or none, if it isn't required). Lower sort = further back.
    |
    */

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['name', 'description', 'parsed_description', 'sort', 'character_creator_id', 'is_mandatory'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'character_creator_layer_group';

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
     * The creator it belongs to.
     */
    public function creator() {
        return $this->belongsTo(CharacterCreator::class, 'character_creator_id');
    }

    /**
     * Its options, in the order members see them.
     */
    public function layerOptions() {
        return $this->hasMany(LayerOption::class, 'layer_group_id')->orderBy('sort', 'DESC')->orderBy('id');
    }

    /**
     * @return string
     */
    public function getEditUrlAttribute() {
        return url('admin/data/creators/layergroup/edit/'.$this->id);
    }
}
