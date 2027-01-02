<?php

namespace App\Models\Mustang;

use App\Models\Currency\Currency;
use App\Models\Model;
use App\Models\Species\Species;
use App\Models\Species\Subtype;
use App\Models\User\User;
use Illuminate\Database\Eloquent\SoftDeletes;

class MustangDesignUpdate extends Model {
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'mustang_id', 'status', 'user_id', 'staff_id',
        'comments', 'staff_comments', 'data', 'extension',
        'use_cropper', 'x0', 'x1', 'y0', 'y1',
        'hash', 'species_id', 'subtype_id',
        'has_comments', 'has_image', 'has_addons', 'has_features',
        'submitted_at', 'update_type', 'fullsize_hash',
        'approval_votes', 'rejection_votes',
        'registered_name', 'fee_currency_id', 'fee_amount', 'show_background', 'height',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'design_updates';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'submitted_at' => 'datetime',
    ];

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
     * Get the mustang associated with the design update.
     */
    public function mustang() {
        return $this->belongsTo(Mustang::class, 'mustang_id');
    }

    /**
     * Get the user who created the design update.
     */
    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the staff who processed the design update.
     */
    public function staff() {
        return $this->belongsTo(User::class, 'staff_id');
    }

    /**
     * Get the species of the design update.
     */
    public function species() {
        return $this->belongsTo(Species::class, 'species_id');
    }

    /**
     * Get the subtype of the design update.
     */
    public function subtype() {
        return $this->belongsTo(Subtype::class, 'subtype_id');
    }

    /**
     * Get the currency the registration fee was paid in.
     */
    public function feeCurrency() {
        return $this->belongsTo(Currency::class, 'fee_currency_id');
    }

    /**
     * Get the features (traits) attached to the design update, ordered by display order.
     */
    public function features() {
        $query = $this
            ->hasMany(MustangFeature::class, 'mustang_image_id')->where('mustang_features.mustang_type', 'Update')
            ->join('features', 'features.id', '=', 'mustang_features.feature_id')
            ->leftJoin('feature_categories', 'feature_categories.id', '=', 'features.feature_category_id')
            ->select(['mustang_features.*', 'features.*', 'mustang_features.id AS mustang_feature_id', 'feature_categories.sort']);

        return $query->orderByDesc('sort');
    }

    /**
     * Get the features (traits) attached to the design update with no extra sorting.
     */
    public function rawFeatures() {
        return $this->hasMany(MustangFeature::class, 'mustang_image_id')->where('mustang_features.mustang_type', 'Update');
    }

    /**
     * Get the designers attached to the design update.
     */
    public function designers() {
        return $this->hasMany(MustangImageCreator::class, 'mustang_image_id')->where('type', 'Designer')->where('mustang_type', 'Update');
    }

    /**
     * Get the artists attached to the design update.
     */
    public function artists() {
        return $this->hasMany(MustangImageCreator::class, 'mustang_image_id')->where('type', 'Artist')->where('mustang_type', 'Update');
    }

    /**********************************************************************************************

        SCOPES

    **********************************************************************************************/

    /**
     * Scope a query to only include active (Open or Pending) update requests.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query) {
        return $query->where('status', '!=', 'Approved')->where('status', '!=', 'Rejected');
    }

    /**
     * Scope a query to only include Geno approval requests.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeGenos($query) {
        $query->select('design_updates.*')->where('update_type', 'Geno');
    }

    /**
     * Scope a query to only include mustang design update requests.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeMustangs($query) {
        $query->select('design_updates.*')->where('update_type', 'Mustang');
    }

    /**
     * Scope a query to sort updates by oldest first.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSortOldest($query) {
        return $query->orderBy('id');
    }

    /**
     * Scope a query to sort updates by newest first.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSortNewest($query) {
        return $query->orderBy('id', 'DESC');
    }

    /**********************************************************************************************

        ACCESSORS

    **********************************************************************************************/

    /**
     * Get the data attribute as an associative array.
     *
     * @return array
     */
    public function getDataAttribute() {
        return json_decode($this->attributes['data'], true);
    }

    /**
     * Get the items (UserItem IDs) attached to this update request.
     *
     * @return array
     */
    public function getInventoryAttribute() {
        // This is for showing the addons page
        // just need to retrieve a list of stack IDs to tell which ones to check

        return $this->data && isset($this->data['user']['user_items']) ? $this->data['user']['user_items'] : [];
    }

    /**
     * Get the user-owned currencies attached to this update request.
     *
     * @return array
     */
    public function getUserBankAttribute() {
        return $this->data && isset($this->data['user']['currencies']) ? $this->data['user']['currencies'] : [];
    }

    /**
     * Get the mustang-owned currencies attached to this update request.
     *
     * @return array
     */
    public function getMustangBankAttribute() {
        return $this->data && isset($this->data['mustang']['currencies']) ? $this->data['mustang']['currencies'] : [];
    }

    /**
     * Checks whether this is a mustang's Registration. Genos have Geno approvals instead.
     *
     * @return bool
     */
    public function getIsRegistrationAttribute() {
        return $this->update_type == 'Mustang' || ($this->update_type === null && $this->mustang && !$this->mustang->is_geno);
    }

    /**
     * Gets what this kind of request is called.
     *
     * @return string
     */
    public function getTypeNameAttribute() {
        return $this->isRegistration ? 'Registration' : 'Geno Approval';
    }

    /**
     * Gets the name of each section of the form. Registering doesn't change traits.
     *
     * @return array
     */
    public function getSectionNamesAttribute() {
        return ['image' => $this->isRegistration ? 'Registration Artwork' : 'Masterlist Image']
            + ($this->isRegistration ? [] : ['traits' => 'Traits'])
            + ['addons' => 'Add-ons', 'comments' => 'Comments'];
    }

    /**
     * Gets what a draft still needs before it can be submitted, besides being saved.
     *
     * @return array
     */
    public function getMissingAttribute() {
        return array_keys(array_filter([
            'a Registered Title' => $this->isRegistration && !$this->registered_name,
            'the artwork'        => !$this->has_image,
        ]));
    }

    /**
     * Check if all sections of the form have been saved, and nothing is missing.
     *
     * @return bool
     */
    public function getIsCompleteAttribute() {
        return $this->has_comments && $this->has_addons && $this->has_features && !$this->missing;
    }

    /**
     * Gets the file directory containing the model's image.
     *
     * @return string
     */
    public function getImageDirectoryAttribute() {
        return 'images/mustang-updates/'.floor($this->id / 1000);
    }

    /**
     * Gets the file name of the model's image.
     *
     * @return string
     */
    public function getImageFileNameAttribute() {
        return $this->id.'_'.$this->hash.'.'.$this->extension;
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
        return asset($this->imageDirectory.'/'.$this->imageFileName);
    }

    /**
     * Gets the file name of the model's thumbnail image.
     *
     * @return string
     */
    public function getThumbnailFileNameAttribute() {
        if (config('lorekeeper.settings.masterlist_image_format') != null && config('lorekeeper.settings.masterlist_image_format') != $this->extension) {
            $extension = config('lorekeeper.settings.masterlist_image_format');
        } else {
            $extension = $this->extension;
        }

        return $this->id.'_'.$this->hash.'_th.'.$extension;
    }

    /**
     * Gets the path to the file directory containing the model's thumbnail image.
     *
     * @return string
     */
    public function getThumbnailPathAttribute() {
        return $this->imagePath;
    }

    /**
     * Gets the URL of the model's thumbnail image.
     *
     * @return string
     */
    public function getThumbnailUrlAttribute() {
        return asset($this->imageDirectory.'/'.$this->thumbnailFileName);
    }

    /**
     * Gets the URL of the design update request.
     *
     * @return string
     */
    public function getUrlAttribute() {
        return url('designs/'.$this->id);
    }

    /**********************************************************************************************

        OTHER FUNCTIONS

    **********************************************************************************************/

    /**
     * Get the available currencies that the user can attach to this update request.
     *
     * @param string $type
     *
     * @return array
     */
    public function getBank($type) {
        if ($type == 'user') {
            $currencies = $this->userBank;
        } else {
            $currencies = $this->mustangBank;
        }
        if (!count($currencies)) {
            return [];
        }
        $ids = array_keys($currencies);
        $result = Currency::whereIn('id', $ids)->get();
        foreach ($result as $i=> $currency) {
            $currency->quantity = $currencies[$currency->id];
        }

        return $result;
    }
}
