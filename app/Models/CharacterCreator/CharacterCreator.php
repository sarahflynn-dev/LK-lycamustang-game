<?php

namespace App\Models\CharacterCreator;

use App\Models\Currency\Currency;
use App\Models\Item\Item;
use App\Models\Model;
use Illuminate\Support\Str;

class CharacterCreator extends Model {
    /*
    |--------------------------------------------------------------------------
    | Character Creator (extension by Cylunny)
    |--------------------------------------------------------------------------
    |
    | A dress-up style builder: stacked image layers members pick and colour.
    | The finished picture can be used on a Character (Handler).
    |
    */

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'description', 'parsed_description', 'cost', 'item_id', 'currency_id', 'is_visible',
        'allow_character_creation', 'artist_credit', 'image_hash', 'image_extension', 'sort',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'character_creators';

    /**
     * @var bool
     */
    public $timestamps = true;

    /**
     * Validation rules for creating and updating.
     *
     * @var array
     */
    public static $rules = [
        'name'          => 'required|between:3,100',
        'description'   => 'nullable|max:20000',
        'cost'          => 'required|integer|min:0|max:1000000',
        'currency_id'   => 'nullable|integer',
        'item_id'       => 'nullable|integer',
        'artist_credit' => 'nullable|string|max:100',
        'image'         => 'nullable|mimes:png,jpg,jpeg,gif,webp|max:4096',
    ];

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * The currency it costs, if any.
     */
    public function currency() {
        return $this->belongsTo(Currency::class, 'currency_id');
    }

    /**
     * The item it costs, if any.
     */
    public function item() {
        return $this->belongsTo(Item::class, 'item_id');
    }

    /**
     * The layer groups, bottom first.
     */
    public function layerGroups() {
        return $this->hasMany(LayerGroup::class, 'character_creator_id')->orderBy('sort')->orderBy('id');
    }

    /**********************************************************************************************

        SCOPES

    **********************************************************************************************/

    /**
     * Creators members can see. Staff who edit data see hidden ones too.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param \App\Models\User\User|null            $user
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeVisible($query, $user = null) {
        if ($user && $user->hasPower('edit_data')) {
            return $query;
        }

        return $query->where('is_visible', 1);
    }

    /**********************************************************************************************

        ACCESSORS

    **********************************************************************************************/

    /**
     * @return string
     */
    public function getUrlAttribute() {
        return url('character-creator/'.$this->id.'.'.Str::slug($this->name));
    }

    /**
     * @return string
     */
    public function getDisplayNameAttribute() {
        return '<a href="'.$this->url.'">'.e($this->name).'</a>';
    }

    /**
     * @return string
     */
    public function getImageDirectoryAttribute() {
        return 'images/data/character_creators';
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
     * @return string|null
     */
    public function getImageUrlAttribute() {
        return $this->image_hash ? asset($this->imageDirectory.'/'.$this->imageFileName) : null;
    }

    /**
     * What making a picture costs, or null if free.
     *
     * @return string|null
     */
    public function getCostDisplayAttribute() {
        if (!$this->cost) {
            return null;
        }
        if ($this->currency) {
            return $this->currency->display($this->cost);
        }
        if ($this->item) {
            return $this->cost.' '.$this->item->displayName;
        }

        return null;
    }

    /**
     * Everything the in-page builder needs, bottom group first.
     *
     * @return array
     */
    public function getBuilderDataAttribute() {
        $groups = [];
        foreach ($this->layerGroups()->with('layerOptions.layers')->get() as $group) {
            $options = [];
            foreach ($group->layerOptions as $option) {
                $layers = $option->layers->filter(fn ($l) => $l->image_hash);
                $options[] = [
                    'id'      => $option->id,
                    'name'    => $option->name,
                    'colors'  => $layers->where('type', 'color')->values()->map(fn ($l) => ['id' => $l->id, 'name' => $l->name, 'url' => $l->imageUrl])->all(),
                    'details' => $layers->where('type', 'detail')->values()->map(fn ($l) => ['id' => $l->id, 'name' => $l->name, 'url' => $l->imageUrl])->all(),
                    'lines'   => optional($layers->firstWhere('type', 'lines'))->imageUrl,
                ];
            }
            $groups[] = [
                'id'        => $group->id,
                'name'      => $group->name,
                'mandatory' => (bool) $group->is_mandatory,
                'options'   => $options,
            ];
        }

        return $groups;
    }
}
