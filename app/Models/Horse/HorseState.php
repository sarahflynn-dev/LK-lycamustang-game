<?php

namespace App\Models\Horse;

use App\Helpers\Game;
use App\Models\Model;
use App\Models\Mustang\Mustang;
use Carbon\Carbon;

/**
 * A horse's energy, training and care.
 */
class HorseState extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'mustang_id', 'energy', 'energy_at', 'speed', 'stamina', 'strength', 'agility', 'trust', 'care_streak', 'care_day',
    ];

    /**
     * What a horse starts with.
     *
     * @var array
     */
    protected $attributes = ['speed' => 0, 'stamina' => 0, 'strength' => 0, 'agility' => 0, 'trust' => 0, 'care_streak' => 0];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'horse_states';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = ['energy_at' => 'datetime', 'care_day' => 'datetime'];

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Get the horse.
     */
    public function mustang() {
        return $this->belongsTo(Mustang::class, 'mustang_id');
    }

    /**
     * How long one point of energy takes to come back.
     *
     * @return float seconds
     */
    public static function secondsPerEnergy() {
        return Game::setting('energy_hours') * 3600 / Game::setting('energy_max');
    }

    /**
     * Works out the energy the horse has now, from how long ago it was last used.
     *
     * @return int
     */
    public function getCurrentEnergyAttribute() {
        $max = Game::setting('energy_max');
        if ($this->energy === null || !$this->energy_at) {
            return $max;
        }
        $gained = (int) floor(max(0, now()->getTimestamp() - $this->energy_at->getTimestamp()) / self::secondsPerEnergy());

        return min($max, $this->energy + $gained);
    }

    /**
     * When the horse is fully rested, or null if it is already.
     *
     * @return Carbon|null
     */
    public function getEnergyFullAtAttribute() {
        $max = Game::setting('energy_max');
        if ($this->currentEnergy >= $max) {
            return null;
        }

        return $this->energy_at->copy()->addSeconds((int) ceil(($max - $this->energy) * self::secondsPerEnergy()));
    }

    /**
     * Uses energy. The part of a point that was on its way isn't lost.
     *
     * @param int $amount
     */
    public function useEnergy($amount) {
        $current = $this->currentEnergy;
        if ($current < $amount) {
            throw new \Exception('This horse needs '.$amount.' energy, and has '.$current.'.');
        }
        if ($current >= Game::setting('energy_max')) {
            $this->energy_at = now();
        } else {
            $this->energy_at = $this->energy_at->copy()->addSeconds((int) floor(($current - $this->energy) * self::secondsPerEnergy()));
        }
        $this->energy = $current - $amount;
    }

    /**
     * Counts the days of full care in a row. It's kept until a whole day is missed.
     *
     * @return int
     */
    public function getCurrentStreakAttribute() {
        return $this->care_day && $this->care_day->gte(Carbon::yesterday()) ? $this->care_streak : 0;
    }

    /**
     * Whether the horse is cared for well enough to train better.
     *
     * @return bool
     */
    public function getHasCareBonusAttribute() {
        return $this->currentStreak >= Game::setting('care_streak_days');
    }
    /**
     * What can be trained.
     */
    public const STATS = ['speed' => 'Speed', 'stamina' => 'Stamina', 'strength' => 'Strength', 'agility' => 'Agility', 'trust' => 'Trust'];

    /**
     * The most a stat can reach.
     */
    public const MAX_STAT = 100;
}
