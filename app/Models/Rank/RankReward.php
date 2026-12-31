<?php

namespace App\Models\Rank;

use App\Models\Model;
use Carbon\Carbon;

class RankReward extends Model {
    /*
    |--------------------------------------------------------------------------
    | Rank Rewards (extension by CH3RVB, Newt and Moif)
    |--------------------------------------------------------------------------
    |
    | Rewards given to every member of a rank each day, week or month.
    |
    */

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['name', 'rank_id', 'data', 'is_active', 'reward_time', 'last_rewarded_at'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rank_rewards';

    /**
     * @var array
     */
    protected $casts = [
        'last_rewarded_at' => 'datetime',
    ];

    /**
     * Validation rules for creating and updating.
     *
     * @var array
     */
    public static $rules = [
        'name'              => 'required|between:3,100',
        'rank_id'           => 'required|exists:ranks,id',
        'reward_time'       => 'required|in:1,2,3',
        'rewardable_type'   => 'required|array',
        'rewardable_type.*' => 'required|in:Item,Currency,LootTable,Raffle,Geno',
        'rewardable_id'     => 'required|array',
        'rewardable_id.*'   => 'required|integer',
        'quantity'          => 'required|array',
        'quantity.*'        => 'required|integer|min:1|max:100000',
    ];

    /**
     * Error messages for the rules.
     *
     * @var array
     */
    public static $messages = [
        'rewardable_type.required' => 'Add at least one reward.',
        'rewardable_id.*.required' => 'Choose what each reward is.',
        'quantity.*.min'           => 'Each reward needs a quantity of at least 1.',
    ];

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * The rank whose members get the reward.
     */
    public function rank() {
        return $this->belongsTo(Rank::class, 'rank_id');
    }

    /**********************************************************************************************

        ACCESSORS

    **********************************************************************************************/

    /**
     * The reward rows, as the loot select widget wants them.
     *
     * @return array
     */
    public function getRewardsAttribute() {
        return array_map(fn ($row) => (object) $row, json_decode($this->attributes['data'] ?? '[]', true) ?: []);
    }

    /**
     * The rewards as an assets array, skipping anything that's since been deleted.
     *
     * @return array
     */
    public function getRewardAssetsAttribute() {
        $assets = createAssetsArray();
        foreach ($this->rewards as $row) {
            $class = match ($row->rewardable_type) {
                'Item'      => \App\Models\Item\Item::class,
                'Currency'  => \App\Models\Currency\Currency::class,
                'LootTable' => \App\Models\Loot\LootTable::class,
                'Raffle'    => \App\Models\Raffle\Raffle::class,
                'Geno'      => \App\Models\Mustang\GenoPreset::class,
                default     => null,
            };
            if ($class && $asset = $class::find($row->rewardable_id)) {
                addAsset($assets, $asset, $row->quantity);
            }
        }

        return $assets;
    }

    /**
     * How often, in words.
     *
     * @return string
     */
    public function getTimeTextAttribute() {
        return self::TIMES[$this->reward_time] ?? 'Every Week';
    }

    /**
     * Gets the edit URL.
     *
     * @return string
     */
    public function getEditUrlAttribute() {
        return url('admin/rank-rewards/edit/'.$this->id);
    }

    /**********************************************************************************************

        OTHER FUNCTIONS

    **********************************************************************************************/

    /**
     * Start of the current period: today, this week (from Monday) or this month.
     *
     * @param Carbon|null $now
     *
     * @return Carbon
     */
    public function periodStart($now = null) {
        $now = ($now ?? Carbon::now())->copy();

        return match ((int) $this->reward_time) {
            1       => $now->startOfDay(),
            3       => $now->startOfMonth(),
            default => $now->startOfWeek(Carbon::MONDAY),
        };
    }

    /**
     * Whether this period's reward hasn't been given yet.
     *
     * @param Carbon|null $now
     *
     * @return bool
     */
    public function isDue($now = null) {
        return $this->is_active && (!$this->last_rewarded_at || $this->last_rewarded_at->lt($this->periodStart($now)));
    }

    /**
     * How often a reward is given.
     *
     * @var array
     */
    public const TIMES = [
        1 => 'Every Day',
        2 => 'Every Week',
        3 => 'Every Month',
    ];
}
