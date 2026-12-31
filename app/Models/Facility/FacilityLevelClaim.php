<?php

namespace App\Models\Facility;

use App\Models\Model;

/**
 * A Facility level a user has been rewarded for. Each one pays out once, whatever happens to the Facility later.
 */
class FacilityLevelClaim extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['user_id', 'level_id'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'facility_level_claims';

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;
}
