<?php

namespace App\Models\Sighting;

use App\Models\Gallery\GallerySubmission;
use App\Models\Model;
use App\Models\User\User;

class SightingClaim extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'sighting_id', 'sighting_name', 'user_id', 'gallery_submission_id', 'status', 'staff_id', 'staff_comments',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'sighting_claims';

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * Get the sighting being claimed. Null once the sighting is deleted; the claim stays so its piece can't be used again.
     */
    public function sighting() {
        return $this->belongsTo(Sighting::class, 'sighting_id');
    }

    /**
     * Get the user making the claim.
     */
    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the gallery piece linked as claim art.
     */
    public function submission() {
        return $this->belongsTo(GallerySubmission::class, 'gallery_submission_id');
    }

    /**
     * Get the staff member who approved or rejected the claim.
     */
    public function staff() {
        return $this->belongsTo(User::class, 'staff_id');
    }
}
