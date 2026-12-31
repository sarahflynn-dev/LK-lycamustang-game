<?php

namespace App\Models\Daily;

use App\Models\Currency\Currency;
use App\Models\Item\Item;
use App\Models\Loot\LootTable;
use App\Models\Model;
use App\Models\Raffle\Raffle;

class DailyReward extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'daily_id', 'rewardable_type', 'rewardable_id', 'quantity', 'step',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'daily_rewards';

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * Get the reward. Its model depends on rewardable_type, so don't eager-load it.
     */
    public function reward() {
        return match ($this->rewardable_type) {
            'Currency'  => $this->belongsTo(Currency::class, 'rewardable_id'),
            'LootTable' => $this->belongsTo(LootTable::class, 'rewardable_id'),
            'Raffle'    => $this->belongsTo(Raffle::class, 'rewardable_id'),
            'Geno'      => $this->belongsTo(\App\Models\Mustang\GenoPreset::class, 'rewardable_id'),
            default     => $this->belongsTo(Item::class, 'rewardable_id'),
        };
    }

    /**********************************************************************************************

        ACCESSORS

    **********************************************************************************************/

    /**
     * Gets the image for the reward.
     *
     * @return string|null
     */
    public function getRewardImageAttribute() {
        return match ($this->rewardable_type) {
            'Item', 'Geno' => $this->reward?->imageUrl,
            'Currency'  => $this->reward?->currencyImageUrl,
            'LootTable' => asset('images/dailies/loot.png'),
            'Raffle'    => asset('images/dailies/raffle.png'),
            default     => null,
        };
    }

    /**
     * Gets the reward's name.
     *
     * @return string
     */
    public function getRewardNameAttribute() {
        return $this->reward?->name ?? 'Deleted '.strtolower(self::TYPES[$this->rewardable_type] ?? 'reward');
    }

    /**
     * The kinds of reward a daily can give.
     *
     * @var array
     */
    public const TYPES = ['Item' => 'Item', 'Currency' => 'Currency', 'LootTable' => 'Loot Table', 'Raffle' => 'Raffle Ticket', 'Geno' => 'Random Geno'];
}
