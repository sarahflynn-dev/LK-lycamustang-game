<?php

namespace App\Models\Mustang;

use App\Models\Daily\DailyReward;
use App\Models\Facility\FacilityLevel;
use App\Models\Item\ItemTag;
use App\Models\Loot\Loot;
use App\Models\Mission\MissionReward;
use App\Models\Model;
use App\Models\Patrol\Patrol;
use App\Models\Patrol\PatrolEvent;
use App\Models\Rank\RankReward;
use App\Models\Rarity;
use App\Models\Story\StoryEndingReward;
use App\Models\Story\StoryPage;
use App\Models\Xp\Level;

/**
 * A saved set of limits for a random Geno, given as a reward.
 */
class GenoPreset extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'rarity_id', 'max_markings', 'max_mutations', 'max_anomalies', 'temperament',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'geno_presets';

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Get the rarest base coat it can draw.
     */
    public function rarity() {
        return $this->belongsTo(Rarity::class, 'rarity_id');
    }

    /**
     * Displays the preset's name, linked to the user's Genos.
     *
     * @return string
     */
    public function getDisplayNameAttribute() {
        return '<a href="'.url('mustangs/genos').'">'.e($this->name).'</a>';
    }

    /**
     * Gets the picture shown for the reward.
     *
     * @return string
     */
    public function getImageUrlAttribute() {
        return asset('images/geno-th.png');
    }

    /**
     * Gets the asset type for asset management.
     *
     * @return string
     */
    public function getAssetTypeAttribute() {
        return 'geno_presets';
    }

    /**
     * Gets the limits, for the generator.
     *
     * @return array
     */
    public function getLimitsAttribute() {
        return [
            'rarity'      => $this->rarity_id ? ($this->rarity->sort ?? 0) : null,
            'markings'    => $this->max_markings,
            'mutations'   => $this->max_mutations,
            'anomalies'   => $this->max_anomalies,
            'temperament' => $this->temperament,
        ];
    }

    /**
     * Lists the kinds of reward that give this Geno, so it isn't deleted while it's in use.
     *
     * @return array
     */
    public function getUsesAttribute() {
        $uses = [];
        foreach (['a loot table' => Loot::class, 'a mission' => MissionReward::class, 'a daily' => DailyReward::class, 'a story ending' => StoryEndingReward::class] as $label => $class) {
            if ($class::where('rewardable_type', 'Geno')->where('rewardable_id', $this->id)->exists()) {
                $uses[] = $label;
            }
        }
        if (StoryPage::where('collect_type', 'Geno')->where('collect_id', $this->id)->exists()) {
            $uses[] = 'a story page';
        }
        $has = fn ($rewards) => collect($rewards)->contains(fn ($reward) => $reward['type'] == 'Geno' && $reward['id'] == $this->id);
        if (Level::all()->contains(fn ($level) => $has($level->rewards))) {
            $uses[] = 'a level';
        }
        if (FacilityLevel::all()->contains(fn ($level) => $has($level->rewards))) {
            $uses[] = 'a Facility level';
        }
        if (Patrol::all()->contains(fn ($patrol) => $has($patrol->rewards) || $has($patrol->fail_rewards))) {
            $uses[] = 'a Trail Patrol';
        }
        if (PatrolEvent::all()->contains(fn ($event) => collect($event->choices)->contains(fn ($choice) => $has($choice['pass_rewards']) || $has($choice['fail_rewards'])))) {
            $uses[] = 'a patrol event';
        }
        if (RankReward::all()->contains(fn ($reward) => collect($reward->rewards)->contains(fn ($row) => $row->rewardable_type == 'Geno' && $row->rewardable_id == $this->id))) {
            $uses[] = 'a rank reward';
        }
        if (ItemTag::where('tag', 'box')->get()->contains(fn ($tag) => isset($tag->data['geno_presets'][$this->id]))) {
            $uses[] = 'a box';
        }

        return $uses;
    }
}
