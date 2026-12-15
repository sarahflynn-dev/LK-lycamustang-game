<?php

namespace App\Models\Mustang;

use App\Models\Feature\Feature;
use App\Models\Model;

class MustangFeature extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'mustang_image_id', 'feature_id', 'data', 'mustang_type',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'mustang_features';

    /**
     * The relationships that should always be loaded.
     *
     * @var array
     */
    protected $with = ['feature'];

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * Get the image associated with this record.
     */
    public function image() {
        return $this->belongsTo(MustangImage::class, 'mustang_image_id');
    }

    /**
     * Get the feature (mustang trait) associated with this record.
     */
    public function feature() {
        return $this->belongsTo(Feature::class, 'feature_id');
    }
}
