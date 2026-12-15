<?php

namespace App\Models\Recipe;

use App\Models\Currency\Currency;
use App\Models\Item\Item;
use App\Models\Model;

class RecipeLimit extends Model {
    /**
     * Requirement types, as staff see them.
     *
     * @var array
     */
    public const TYPES = [
        'Item'     => 'Owns an item',
        'Currency' => 'Holds currency',
        'Recipe'   => 'Knows a recipe',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'recipe_id', 'limit_type', 'limit_id', 'quantity',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'recipe_limits';

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * Get the recipe this requirement belongs to.
     */
    public function recipe() {
        return $this->belongsTo(Recipe::class);
    }

    /**
     * Get the item, currency or recipe this requirement asks for.
     */
    public function reward() {
        return match ($this->limit_type) {
            'Currency' => $this->belongsTo(Currency::class, 'limit_id'),
            'Recipe'   => $this->belongsTo(Recipe::class, 'limit_id'),
            default    => $this->belongsTo(Item::class, 'limit_id'),
        };
    }

    /**********************************************************************************************

        ACCESSORS

    **********************************************************************************************/

    /**
     * Describes the requirement for display.
     *
     * @return string
     */
    public function getDisplayAttribute() {
        $model = $this->reward;
        if (!$model) {
            return 'Something that was deleted';
        }

        return match ($this->limit_type) {
            'Item'     => 'Own '.$this->quantity.' × '.$model->displayName,
            'Currency' => 'Hold '.$model->display($this->quantity),
            'Recipe'   => 'Know the '.$model->displayName.' recipe',
            default    => '',
        };
    }
}
