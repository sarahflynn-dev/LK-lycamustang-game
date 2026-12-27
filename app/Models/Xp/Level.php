<?php

namespace App\Models\Xp;

use App\Models\Currency\Currency;
use App\Models\Item\Item;
use App\Models\Loot\LootTable;
use App\Models\Model;

class Level extends Model {
    /** The kinds of reward a level can give. */
    public const REWARD_TYPES = [
        'Item'      => Item::class,
        'Currency'  => Currency::class,
        'LootTable' => LootTable::class,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'xp', 'rewards',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'levels';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'rewards' => 'array',
    ];

    /**
     * Gets what can be picked as a reward, by type.
     *
     * @return array
     */
    public static function rewardChoices() {
        return [
            'Item'      => Item::orderBy('name')->pluck('name', 'id'),
            'Currency'  => Currency::where('is_user_owned', 1)->orderBy('name')->pluck('name', 'id'),
            'LootTable' => LootTable::orderBy('name')->pluck('name', 'id'),
        ];
    }

    /**
     * Gets the rewards as an assets array, skipping anything that's since been deleted.
     *
     * @return array
     */
    public function getRewardAssetsAttribute() {
        $assets = createAssetsArray();
        foreach ($this->rewards ?? [] as $reward) {
            $class = self::REWARD_TYPES[$reward['type']] ?? null;
            if ($class && $asset = $class::find($reward['id'])) {
                addAsset($assets, $asset, $reward['quantity']);
            }
        }

        return $assets;
    }

    /**
     * Gets the rewards in words, or null if there are none.
     *
     * @return string|null
     */
    public function getRewardTextAttribute() {
        $assets = $this->rewardAssets;

        return array_filter($assets) ? createRewardsString($assets) : null;
    }
}
