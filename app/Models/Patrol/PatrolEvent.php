<?php

namespace App\Models\Patrol;

use App\Models\Model;

/**
 * Something that can happen on a Trail Patrol, with 2 to 4 choices. Each choice has a name, an optional stat check,
 * and what happens and is found when it works and when it doesn't.
 */
class PatrolEvent extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['patrol_id', 'name', 'text', 'choices', 'is_active'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'patrol_events';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = ['choices' => 'array', 'is_active' => 'boolean'];

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Get the only patrol it happens on, if it isn't for all of them.
     */
    public function patrol() {
        return $this->belongsTo(Patrol::class, 'patrol_id');
    }
    /**
     * The most choices an event can have.
     */
    public const MAX_CHOICES = 4;
}
