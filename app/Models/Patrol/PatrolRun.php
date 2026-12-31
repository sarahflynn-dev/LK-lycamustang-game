<?php

namespace App\Models\Patrol;

use App\Models\Character\Character;
use App\Models\Item\Item;
use App\Models\Model;
use App\Models\Mustang\Mustang;

/**
 * A Trail Patrol a user has sent out.
 */
class PatrolRun extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id', 'patrol_id', 'mustang_ids', 'character_ids', 'stats', 'item_id', 'bonus', 'event_id', 'ends_at', 'finished_at', 'result',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'patrol_runs';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'mustang_ids' => 'array', 'character_ids' => 'array', 'stats' => 'array', 'result' => 'array', 'ends_at' => 'datetime', 'finished_at' => 'datetime',
    ];

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Get where it went.
     */
    public function patrol() {
        return $this->belongsTo(Patrol::class, 'patrol_id');
    }

    /**
     * Get what happened on the way.
     */
    public function event() {
        return $this->belongsTo(PatrolEvent::class, 'event_id');
    }

    /**
     * Get the item used on it.
     */
    public function item() {
        return $this->belongsTo(Item::class, 'item_id');
    }

    /**
     * Whether the group is back.
     *
     * @return bool
     */
    public function getIsBackAttribute() {
        return $this->ends_at->isPast();
    }

    /**
     * Lists everyone on it, with links.
     *
     * @return string
     */
    public function getMembersAttribute() {
        return Mustang::with('category')->whereIn('id', $this->mustang_ids)->get()->concat(Character::whereIn('id', $this->character_ids)->get())->map(fn ($member) => $member->displayName)->implode(', ');
    }
}
