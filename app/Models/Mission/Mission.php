<?php

namespace App\Models\Mission;

use App\Models\Character\CharacterCategory;
use App\Models\Model;
use App\Models\Prerequisite\HasPrerequisites;
use Carbon\Carbon;

class Mission extends Model {
    use HasPrerequisites;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'mission_category_id', 'name', 'summary', 'description', 'parsed_description', 'is_active',
        'start_at', 'end_at', 'hide_before_start', 'hide_after_end', 'has_image', 'prefix',
        'hide_submissions', 'staff_only', 'hash', 'character_category_id', 'character_category_limit',
        'facility_only',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'missions';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'start_at' => 'datetime',
        'end_at'   => 'datetime',
    ];

    /**
     * Validation rules for mustang creation.
     *
     * @var array
     */
    public static $createRules = [
        'character_category_id'    => 'nullable|integer|exists:character_categories,id',
        'character_category_limit' => 'nullable|integer|between:1,50',
        'mission_category_id'      => 'nullable',
        'name'                     => 'required|unique:missions|between:3,100',
        'prefix'                   => 'nullable|unique:missions|between:2,10',
        'summary'                  => 'nullable',
        'description'              => 'nullable',
        'image'                    => 'mimes:png',
    ];

    /**
     * Validation rules for mustang updating.
     *
     * @var array
     */
    public static $updateRules = [
        'character_category_id'    => 'nullable|integer|exists:character_categories,id',
        'character_category_limit' => 'nullable|integer|between:1,50',
        'mission_category_id'      => 'nullable',
        'name'                     => 'required|between:3,100',
        'prefix'                   => 'nullable|between:2,10',
        'summary'                  => 'nullable',
        'description'              => 'nullable',
        'image'                    => 'mimes:png',
    ];

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * Get the category the mission belongs to.
     */
    public function category() {
        return $this->belongsTo(MissionCategory::class, 'mission_category_id');
    }

    /**
     * Get the rewards attached to this mission.
     */
    public function rewards() {
        return $this->hasMany(MissionReward::class, 'mission_id');
    }

    /**
     * Get the category the mission places human characters in.
     */
    public function characterCategory() {
        return $this->belongsTo(CharacterCategory::class, 'character_category_id');
    }

    /**********************************************************************************************

        SCOPES

    **********************************************************************************************/

    /**
     * Scope a query to only include active missions.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query) {
        return $query->where('is_active', 1)
            ->where(function ($query) {
                $query->whereNull('start_at')->orWhere('start_at', '<', Carbon::now())->orWhere(function ($query) {
                    $query->where('start_at', '>=', Carbon::now())->where('hide_before_start', 0);
                });
            })->where(function ($query) {
                $query->whereNull('end_at')->orWhere('end_at', '>', Carbon::now())->orWhere(function ($query) {
                    $query->where('end_at', '<=', Carbon::now())->where('hide_after_end', 0);
                });
            });
    }

    /**
     * Scope a query to open or closed missions.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param bool                                  $isOpen
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOpen($query, $isOpen) {
        if ($isOpen) {
            $query->where(function ($query) {
                $query->whereNull('end_at')->where('start_at', '<', Carbon::now());
            })->orWhere(function ($query) {
                $query->whereNull('start_at')->where('end_at', '>', Carbon::now());
            })->orWhere(function ($query) {
                $query->where('start_at', '<', Carbon::now())->where('end_at', '>', Carbon::now());
            })->orWhere(function ($query) {
                $query->whereNull('end_at')->whereNull('start_at');
            });
        } else {
            $query->where(function ($query) {
                $query->whereNull('end_at')->where('start_at', '>', Carbon::now());
            })->orWhere(function ($query) {
                $query->whereNull('start_at')->where('end_at', '<', Carbon::now());
            })->orWhere('start_at', '>', Carbon::now())->orWhere('end_at', '<', Carbon::now());
        }
    }

    /**
     * Scope a query to include or exclude staff-only missions.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param \App\Models\User\User                 $user
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeStaffOnly($query, $user) {
        if ($user && $user->isStaff) {
            return $query;
        }

        return $query->where('staff_only', 0);
    }

    /**
     * Scope a query to only include missions the user may enter. Wild herds can't enter Facility missions.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param \App\Models\User\User                 $user
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOpenToHerd($query, $user) {
        return $user->isWildHerd ? $query->where('facility_only', 0) : $query;
    }

    /**
     * Scope a query to sort missions in alphabetical order.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param bool                                  $reverse
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSortAlphabetical($query, $reverse = false) {
        return $query->orderBy('name', $reverse ? 'DESC' : 'ASC');
    }

    /**
     * Scope a query to sort missions in category order.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSortCategory($query) {
        if (MissionCategory::all()->count()) {
            return $query->orderBy(MissionCategory::select('sort')->whereColumn('missions.mission_category_id', 'mission_categories.id'), 'DESC');
        }

        return $query;
    }

    /**
     * Scope a query to sort features by newest first.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSortNewest($query) {
        return $query->orderBy('id', 'DESC');
    }

    /**
     * Scope a query to sort features oldest first.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSortOldest($query) {
        return $query->orderBy('id');
    }

    /**
     * Scope a query to sort missions by start date.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param bool                                  $reverse
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSortStart($query, $reverse = false) {
        return $query->orderBy('start_at', $reverse ? 'DESC' : 'ASC');
    }

    /**
     * Scope a query to sort missions by end date.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param bool                                  $reverse
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSortEnd($query, $reverse = false) {
        return $query->orderBy('end_at', $reverse ? 'DESC' : 'ASC');
    }

    /**
     * Gets the missions a user can enter right now, for a drop-down.
     *
     * @param \App\Models\User\User $user
     * @param int|null              $keepId a mission already chosen, which stays in the list
     *
     * @return array
     */
    public static function getEnterable($user, $keepId = null) {
        return self::active()->openToHerd($user)->with('prerequisites')->sortAlphabetical()->get()
            ->filter(fn ($mission) => $mission->id == $keepId || $mission->meetsPrerequisites($user))
            ->pluck('name', 'id')->toArray();
    }

    /**********************************************************************************************

        ACCESSORS

    **********************************************************************************************/

    /**
     * Displays the model's name, linked to its encyclopedia page.
     *
     * @return string
     */
    public function getDisplayNameAttribute() {
        return '<a href="'.$this->idUrl.'" class="display-mission">'.$this->name.'</a>';
    }

    /**
     * Gets the file directory containing the model's image.
     *
     * @return string
     */
    public function getImageDirectoryAttribute() {
        return 'images/data/missions';
    }

    /**
     * Gets the file name of the model's image.
     *
     * @return string
     */
    public function getImageFileNameAttribute() {
        return $this->hash.$this->id.'-image.png';
    }

    /**
     * Gets the path to the file directory containing the model's image.
     *
     * @return string
     */
    public function getImagePathAttribute() {
        return public_path($this->imageDirectory);
    }

    /**
     * Gets the URL of the model's image.
     *
     * @return string
     */
    public function getImageUrlAttribute() {
        if (!$this->has_image) {
            return null;
        }

        return asset($this->imageDirectory.'/'.$this->imageFileName);
    }

    /**
     * Gets the URL of the model's encyclopedia page.
     *
     * @return string
     */
    public function getUrlAttribute() {
        return url('missions/missions?name='.$this->name);
    }

    /**
     * Gets the URL of the individual mission's page, by ID.
     *
     * @return string
     */
    public function getIdUrlAttribute() {
        return url('missions/'.$this->id);
    }

    /**
     * Gets the mission's asset type for asset management.
     *
     * @return string
     */
    public function getAssetTypeAttribute() {
        return 'missions';
    }

    /**
     * Gets the admin edit URL.
     *
     * @return string
     */
    public function getAdminUrlAttribute() {
        return url('admin/data/missions/edit/'.$this->id);
    }

    /**
     * Gets the power required to edit this model.
     *
     * @return string
     */
    public function getAdminPowerAttribute() {
        return 'edit_data';
    }
}
