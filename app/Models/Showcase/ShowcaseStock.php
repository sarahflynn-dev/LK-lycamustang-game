<?php

namespace App\Models\Showcase;

use App\Models\Item\Item;
use App\Models\Model;

class ShowcaseStock extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'showcase_id', 'item_id', 'quantity', 'data', 'stock_type', 'is_visible',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'showcase_stock';

    /**
     * The stack's data (the same as the inventory stack it came from).
     *
     * @return array|null
     */
    public function getDataAttribute() {
        return json_decode($this->attributes['data'] ?? 'null', true);
    }

    /**
     * The item.
     */
    public function item() {
        return $this->belongsTo(Item::class);
    }

    /**
     * The showcase.
     */
    public function showcase() {
        return $this->belongsTo(Showcase::class, 'showcase_id');
    }

    /**
     * Scope a query to stock on display.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query) {
        return $query->where('is_visible', 1);
    }
}
