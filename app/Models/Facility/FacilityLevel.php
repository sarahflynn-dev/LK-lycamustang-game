<?php

namespace App\Models\Facility;

use App\Models\Xp\Level;

/**
 * A level a Facility reaches from its mustangs' combined XP. Works like the levels of a mustang or handler.
 */
class FacilityLevel extends Level {
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'facility_levels';
}
