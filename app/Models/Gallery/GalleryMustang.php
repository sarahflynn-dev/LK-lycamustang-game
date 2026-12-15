<?php

namespace App\Models\Gallery;

use App\Models\Model;
use App\Models\Mustang\Mustang;

class GalleryMustang extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'gallery_submission_id', 'mustang_id',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'gallery_submission_mustangs';

    /**
     * Get the submission this is attached to.
     */
    public function submission() {
        return $this->belongsTo(GallerySubmission::class, 'gallery_submission_id');
    }

    /**
     * Get the mustang being attached to the submission.
     */
    public function mustang() {
        return $this->belongsTo(Mustang::class, 'mustang_id');
    }
}
