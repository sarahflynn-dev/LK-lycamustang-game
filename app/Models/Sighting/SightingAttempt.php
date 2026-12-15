<?php

namespace App\Models\Sighting;

use App\Models\Model;
use App\Models\User\User;

class SightingAttempt extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'sighting_id', 'user_id', 'scenarios', 'rolls_passed', 'status', 'ended_at',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'sighting_attempts';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'scenarios' => 'array',
        'ended_at'  => 'datetime',
    ];

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Get the sighting being chased.
     */
    public function sighting() {
        return $this->belongsTo(Sighting::class, 'sighting_id');
    }

    /**
     * Get the user giving chase.
     */
    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Gets the situation the player currently has to respond to.
     *
     * @return array
     */
    public function getScenarioAttribute() {
        $key = $this->scenarios[$this->rolls_passed] ?? null;
        foreach (config('lorekeeper.sightings.scenarios') as $scenarios) {
            if ($key && isset($scenarios[$key])) {
                return $scenarios[$key];
            }
        }

        // The scenario was removed from the config while this chase was going on
        return ['title' => 'The Chase Goes On', 'text' => 'The mustang is still in sight. Which way do you go?', 'choices' => ['Left', 'Right']];
    }
}
