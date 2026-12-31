<?php

namespace App\Models;

use App\Models\Gallery\GallerySubmission;
use App\Models\Story\StoryPage;
use App\Models\User\User;

/**
 * A piece of art that staff approve before something opens: a Facility, or the next part of a story.
 */
class ArtRequest extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id', 'type', 'target_id', 'gallery_submission_id', 'data', 'status', 'staff_id', 'staff_comments',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'art_requests';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = ['data' => 'array'];

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Get the user who sent the request.
     */
    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the staff member who answered it.
     */
    public function staff() {
        return $this->belongsTo(User::class, 'staff_id');
    }

    /**
     * Get the linked gallery piece.
     */
    public function submission() {
        return $this->belongsTo(GallerySubmission::class, 'gallery_submission_id');
    }

    /**
     * Get the story page asking for art, if that's what this is for.
     */
    public function storyPage() {
        return $this->belongsTo(StoryPage::class, 'target_id');
    }

    /**
     * Scope a query to one type's requests that are waiting for staff.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string                                $type
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeWaiting($query, $type) {
        return $query->where('type', $type)->where('status', 'Pending');
    }

    /**
     * What the request is for, in a few words.
     *
     * @return string
     */
    public function getTitleAttribute() {
        if ($this->type == 'facility') {
            return $this->data['facility_name'] ?? 'Facility';
        }

        return $this->data['storyline'] ?? 'Story';
    }
}
