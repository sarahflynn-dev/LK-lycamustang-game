<?php

namespace App\Models\Patrol;

use App\Models\Horse\HorseState;
use App\Models\Model;
use App\Models\WorldExpansion\Location;
use App\Models\Xp\Level;

/**
 * Somewhere horses can be sent on a Trail Patrol.
 */
class Patrol extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'location_id', 'description', 'minutes', 'energy', 'stat', 'difficulty', 'event_chance', 'rewards', 'fail_rewards', 'is_active',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'patrols';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = ['rewards' => 'array', 'fail_rewards' => 'array', 'is_active' => 'boolean'];

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Get the place in the World it goes to.
     */
    public function location() {
        return $this->belongsTo(Location::class, 'location_id')->where('is_active', 1);
    }

    /**
     * Get the events that only happen here.
     */
    public function events() {
        return $this->hasMany(PatrolEvent::class, 'patrol_id');
    }

    /**
     * Scope a query to only include patrols players can go on.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query) {
        return $query->where('is_active', 1);
    }

    /**
     * Writes out how long the patrol takes.
     *
     * @return string
     */
    public function getLengthAttribute() {
        return self::duration($this->minutes);
    }

    /**
     * Writes out a number of minutes, such as "1 hour 30 minutes".
     *
     * @param int $minutes
     *
     * @return string
     */
    public static function duration($minutes) {
        $parts = ['day' => intdiv($minutes, 1440), 'hour' => intdiv($minutes % 1440, 60), 'minute' => $minutes % 60];

        return collect($parts)->filter()->map(fn ($count, $unit) => $count.' '.$unit.($count == 1 ? '' : 's'))->implode(' ');
    }

    /**
     * Gets the name of the stat that decides how it goes, or null if it always succeeds.
     *
     * @return string|null
     */
    public function getStatNameAttribute() {
        return HorseState::STATS[$this->stat] ?? null;
    }

    /**
     * Gets what a successful patrol can bring back, in words.
     *
     * @return string|null
     */
    public function getRewardTextAttribute() {
        return Level::rewardsToText($this->rewards);
    }
}
