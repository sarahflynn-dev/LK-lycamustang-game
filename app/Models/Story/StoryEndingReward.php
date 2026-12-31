<?php

namespace App\Models\Story;

use App\Models\Currency\Currency;
use App\Models\Item\Item;
use App\Models\Loot\LootTable;
use App\Models\Model;
use App\Models\Mustang\GenoPreset;

class StoryEndingReward extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'ending_id', 'rewardable_type', 'rewardable_id', 'quantity',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_ending_rewards';

    /**
     * Get the item, currency or loot table.
     */
    public function reward() {
        return $this->belongsTo(['Item' => Item::class, 'Currency' => Currency::class, 'LootTable' => LootTable::class, 'Geno' => GenoPreset::class][$this->rewardable_type], 'rewardable_id');
    }
}
