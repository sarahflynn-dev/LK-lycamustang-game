<?php

namespace App\Models\Prerequisite;

use App\Models\Character\Character;
use App\Models\Character\CharacterCategory;
use App\Models\Item\Item;
use App\Models\Mission\Mission;
use App\Models\Model;
use App\Models\Story\StoryEndingClaim;
use App\Models\Story\StoryStoryline;
use App\Models\Submission\Submission;
use App\Models\User\UserItem;

class Prerequisite extends Model {
    /**
     * The things that can be required. Handler Roles are the categories human characters are placed in.
     *
     * @var array
     */
    public const TYPES = [
        'Role'      => CharacterCategory::class,
        'Storyline' => StoryStoryline::class,
        'Mission'   => Mission::class,
        'Item'      => Item::class,
    ];

    /**
     * What each type is called on forms.
     *
     * @var array
     */
    public const LABELS = [
        'Role'      => 'Handler Role',
        'Storyline' => 'Completed Storyline',
        'Mission'   => 'Completed Mission',
        'Item'      => 'Item in Inventory',
    ];

    /**
     * Validation rules for forms with prerequisites.
     *
     * @var array
     */
    public static $rules = [
        'prerequisites'            => 'nullable|array|max:20',
        'prerequisites.*.type'     => 'required|in:Role,Storyline,Mission,Item',
        'prerequisites.*.id'       => 'required|integer',
        'prerequisites.*.quantity' => 'nullable|integer|between:1,9999',
    ];

    /**
     * Names for the fields above, used in error messages.
     *
     * @var array
     */
    public static $attributeNames = [
        'prerequisites.*.type'     => 'prerequisite type',
        'prerequisites.*.id'       => 'prerequisite',
        'prerequisites.*.quantity' => 'prerequisite quantity',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'object_type', 'object_id', 'requirement_type', 'requirement_id', 'quantity',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'prerequisites';

    /**
     * Get what is required.
     */
    public function requirement() {
        return $this->belongsTo(self::TYPES[$this->requirement_type], 'requirement_id');
    }

    /**
     * Get what is locked.
     */
    public function object() {
        return $this->belongsTo(self::TYPES[$this->object_type], 'object_id');
    }

    /**
     * Checks whether a user meets this requirement.
     *
     * @param \App\Models\User\User $user
     *
     * @return bool
     */
    public function isMetBy($user) {
        return match ($this->requirement_type) {
            'Role'      => Character::where('user_id', $user->id)->where('character_category_id', $this->requirement_id)->exists(),
            'Storyline' => StoryEndingClaim::where('user_id', $user->id)->whereRelation('ending', 'storyline_id', $this->requirement_id)->exists(),
            'Mission'   => Submission::where('user_id', $user->id)->where('mission_id', $this->requirement_id)->where('status', 'Approved')->exists(),
            'Item'      => $this->countOwned($user) >= $this->quantity,
        };
    }

    /**
     * Checks whether players can see the required thing on the site right now.
     *
     * @return bool
     */
    public function getIsOutAttribute() {
        return match ($this->requirement_type) {
            'Role'      => (bool) $this->requirement->is_visible,
            'Storyline' => (bool) $this->requirement->is_published,
            'Mission'   => Mission::active()->where('id', $this->requirement_id)->where('staff_only', 0)->exists(),
            'Item'      => (bool) $this->requirement->is_released,
        };
    }

    /**
     * Describes the requirement. Things that aren't out yet stay unnamed, unless the user already meets them.
     *
     * @param \App\Models\User\User|null $user
     * @param bool                       $isMet
     *
     * @return string
     */
    public function describe($user = null, $isMet = false) {
        $name = e($this->requirement->name);
        if ($this->isOut) {
            $url = $this->requirement_type == 'Mission' ? $this->requirement->idUrl : $this->requirement->url;
            $name = '<a href="'.e($url).'">'.$name.'</a>';
        } elseif (!$isMet) {
            $name = null;
        }

        return match ($this->requirement_type) {
            'Role'      => 'Have a handler with the '.($name ? $name.' role' : 'right role. It isn\'t out yet'),
            'Storyline' => 'Complete '.($name ? 'the storyline '.$name : 'a storyline that isn\'t out yet'),
            'Mission'   => 'Complete '.($name ? 'the mission '.$name : 'a mission that isn\'t open right now'),
            'Item'      => 'Have '.($name ? $this->quantity.' '.$name : 'an item that isn\'t out yet')
                .($name && $user && !$isMet ? ' (you have '.$this->countOwned($user).')' : ''),
        };
    }

    /**
     * Counts how many of the required item a user owns, including any held in a trade or an entry.
     *
     * @param \App\Models\User\User $user
     *
     * @return int
     */
    private function countOwned($user) {
        return (int) UserItem::where('user_id', $user->id)->where('item_id', $this->requirement_id)->sum('count');
    }
}
