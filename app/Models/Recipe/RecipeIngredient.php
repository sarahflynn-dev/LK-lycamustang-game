<?php

namespace App\Models\Recipe;

use App\Models\Currency\Currency;
use App\Models\Item\Item;
use App\Models\Item\ItemCategory;
use App\Models\Model;

class RecipeIngredient extends Model {
    /**
     * Ingredient types, as staff see them.
     *
     * @var array
     */
    public const TYPES = [
        'Item'          => 'Item',
        'MultiItem'     => 'Any of several items',
        'Category'      => 'Any item in a category',
        'MultiCategory' => 'Any item in several categories',
        'Currency'      => 'Currency',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'recipe_id', 'ingredient_type', 'ingredient_data', 'quantity',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'recipe_ingredients';

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * Get the recipe this ingredient belongs to.
     */
    public function recipe() {
        return $this->belongsTo(Recipe::class);
    }

    /**********************************************************************************************

        ACCESSORS

    **********************************************************************************************/

    /**
     * Gets the list of ids this ingredient refers to.
     *
     * @return array
     */
    public function getDataAttribute() {
        return array_values(array_map('intval', json_decode($this->ingredient_data, true) ?: []));
    }

    /**
     * Checks whether this ingredient is spent from items.
     *
     * @return bool
     */
    public function getIsItemAttribute() {
        return $this->ingredient_type != 'Currency';
    }

    /**
     * Gets the models this ingredient refers to: items, categories or a currency.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getModelsAttribute() {
        return match ($this->ingredient_type) {
            'Item', 'MultiItem'         => Item::whereIn('id', $this->data)->orderBy('name')->get(),
            'Category', 'MultiCategory' => ItemCategory::whereIn('id', $this->data)->orderBy('name')->get(),
            'Currency'                  => Currency::whereIn('id', $this->data)->get(),
            default                     => collect(),
        };
    }

    /**
     * Gets the ids of every item that counts towards this ingredient.
     *
     * @return array
     */
    public function getEligibleItemIdsAttribute() {
        return match ($this->ingredient_type) {
            'Item', 'MultiItem'         => $this->data,
            'Category', 'MultiCategory' => Item::whereIn('item_category_id', $this->data)->pluck('id')->all(),
            default                     => [],
        };
    }

    /**
     * Describes the ingredient for display, e.g. "3 × any Herb".
     *
     * @return string
     */
    public function getDisplayAttribute() {
        $names = $this->models->map(fn ($model) => $model->displayName)->all();

        return match ($this->ingredient_type) {
            'Item'          => $this->quantity.' × '.($names[0] ?? 'a deleted item'),
            'MultiItem'     => $this->quantity.' × any of '.(implode(', ', $names) ?: 'deleted items'),
            'Category'      => $this->quantity.' × any '.($names[0] ?? 'deleted category').' item',
            'MultiCategory' => $this->quantity.' × any item from '.(implode(', ', $names) ?: 'deleted categories'),
            'Currency'      => isset($this->models[0]) ? $this->models[0]->display($this->quantity) : $this->quantity.' of a deleted currency',
            default         => '',
        };
    }
}
