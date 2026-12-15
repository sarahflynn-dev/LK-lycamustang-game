<?php

namespace App\Models\Story;

use App\Models\Model;

class StoryChoice extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'page_id', 'sort', 'text', 'target_type', 'target_id', 'points', 'give_type', 'give_id',
        'give_quantity', 'require_point_id', 'require_operator', 'require_value',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'story_choices';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = ['points' => 'array'];

    /**
     * Get the page.
     */
    public function page() {
        return $this->belongsTo(StoryPage::class, 'page_id');
    }

    /**
     * Checks whether every player can pick this choice.
     */
    public function getIsFreeAttribute() {
        return !$this->give_type && !$this->require_point_id;
    }
}
