<?php

namespace App\Models\Mustang;

use App\Models\Model;
use App\Models\Rarity;
use App\Models\Species\Species;
use App\Models\Species\Subtype;
use App\Models\User\User;
use Illuminate\Database\Eloquent\SoftDeletes;

class MustangImage extends Model {
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'mustang_id', 'user_id', 'species_id', 'subtype_id', 'rarity_id', 'url',
        'extension', 'use_cropper', 'hash', 'fullsize_hash', 'fullsize_extension', 'sort',
        'x0', 'x1', 'y0', 'y1',
        'description', 'parsed_description',
        'is_valid', 'show_background',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'mustang_images';

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Validation rules for image creation.
     *
     * @var array
     */
    public static $createRules = [
        'species_id' => 'required',
        'rarity_id'  => 'required',
        'image'      => 'required|mimes:jpeg,jpg,gif,png,webp|max:20480|dimensions:width=3840,height=2500',
    ];

    /**
     * The exact size base artwork, Geno designs and mustang backgrounds must be, in pixels.
     * Registration and linked artwork can be any size.
     */
    public const ART_WIDTH = 3840;
    public const ART_HEIGHT = 2500;

    /**
     * The rule that checks an upload is exactly the artwork size.
     *
     * @return string
     */
    public static function artSizeRule() {
        return 'dimensions:width='.self::ART_WIDTH.',height='.self::ART_HEIGHT;
    }

    /**
     * The messages shown when an upload is the wrong size or too large.
     *
     * @param string $field
     *
     * @return array
     */
    public static function artSizeMessages($field = 'image') {
        return [
            $field.'.dimensions' => 'The artwork must be exactly '.self::ART_WIDTH.' x '.self::ART_HEIGHT.' pixels.',
            $field.'.max'        => 'The artwork can\'t be larger than 20MB.',
        ];
    }

    /**
     * Validation rules for image updating.
     *
     * @var array
     */
    public static $updateRules = [
        'mustang_id'   => 'required',
        'user_id'      => 'required',
        'species_id'   => 'required',
        'rarity_id'    => 'required',
        'description'  => 'nullable',
        'image'        => 'mimes:jpeg,jpg,gif,png,webp|max:20480',
    ];

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * Get the mustang associated with the image.
     */
    public function mustang() {
        return $this->belongsTo(Mustang::class, 'mustang_id');
    }

    /**
     * Get the user who owned the mustang at the time of image creation.
     */
    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the species of the mustang image.
     */
    public function species() {
        return $this->belongsTo(Species::class, 'species_id');
    }

    /**
     * Get the subtype of the mustang image.
     */
    public function subtype() {
        return $this->belongsTo(Subtype::class, 'subtype_id');
    }

    /**
     * Get the rarity of the mustang image.
     */
    public function rarity() {
        return $this->belongsTo(Rarity::class, 'rarity_id');
    }

    /**
     * Get the features (traits) attached to the mustang image, ordered by display order.
     */
    public function features() {
        $query = $this
            ->hasMany(MustangFeature::class, 'mustang_image_id')->where('mustang_features.mustang_type', 'Mustang')
            ->join('features', 'features.id', '=', 'mustang_features.feature_id')
            ->leftJoin('feature_categories', 'feature_categories.id', '=', 'features.feature_category_id')
            ->select(['mustang_features.*', 'features.*', 'mustang_features.id AS mustang_feature_id', 'feature_categories.sort']);

        return $query->orderByDesc('sort');
    }

    /**
     * Get the designers/artists attached to the mustang image.
     */
    public function creators() {
        return $this->hasMany(MustangImageCreator::class, 'mustang_image_id');
    }

    /**
     * Get the designers attached to the mustang image.
     */
    public function designers() {
        return $this->hasMany(MustangImageCreator::class, 'mustang_image_id')->where('type', 'Designer')->where('mustang_type', 'Mustang');
    }

    /**
     * Get the artists attached to the mustang image.
     */
    public function artists() {
        return $this->hasMany(MustangImageCreator::class, 'mustang_image_id')->where('type', 'Artist')->where('mustang_type', 'Mustang');
    }

    /**********************************************************************************************

        SCOPES

    **********************************************************************************************/

    /**
     * Scope a query to only include images visible to guests and regular logged-in users.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param mixed|null                            $user
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeImages($query, $user = null) {
        if (!$user || !$user->hasPower('manage_mustangs')) {
            return $query->where('is_visible', 1)->orderBy('sort')->orderBy('id', 'DESC');
        } else {
            return $query->orderBy('sort')->orderBy('id', 'DESC');
        }
    }

    /**********************************************************************************************

        ACCESSORS

    **********************************************************************************************/

    /**
     * Gets the file directory containing the model's image.
     *
     * @return string
     */
    public function getImageDirectoryAttribute() {
        return 'images/mustangs/'.floor($this->id / 1000);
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
        return asset($this->imageDirectory.'/'.$this->imageFileName).$this->versionTag;
    }

    /**
     * Gets the file name of the model's fullsize image.
     *
     * @return string
     */
    public function getFullsizeFileNameAttribute() {
        // Backwards compatibility pre v3
        return $this->id.'_'.$this->hash.'_'.$this->fullsize_hash.'_full.'.($this->fullsize_extension ?? $this->extension);
    }

    /**
     * Gets the file name of the model's fullsize image.
     *
     * @return string
     */
    public function getFullsizeUrlAttribute() {
        return asset($this->imageDirectory.'/'.$this->fullsizeFileName).$this->versionTag;
    }

    /**
     * Gets the file name of the model's fullsize image.
     *
     * @param  User
     * @param mixed|null $user
     *
     * @return string
     */
    public function canViewFull($user = null) {
        if (((isset($this->mustang->user_id) && ($user ? $this->mustang->user->id == $user->id : false)) || ($user ? $user->hasPower('manage_mustangs') : false))) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Gets the picture a user sees on the mustang's page: the full-size one for the owner and staff, if it was kept.
     *
     * @param User|null $user
     *
     * @return string
     */
    public function viewUrl($user = null) {
        return $this->canViewFull($user) && $this->fullsize_hash && file_exists($this->imagePath.'/'.$this->fullsizeFileName) ? $this->fullsizeUrl : $this->imageUrl;
    }

    /**
     * Gets the file name of the model's thumbnail image.
     *
     * @return string
     */
    public function getThumbnailFileNameAttribute() {
        return $this->id.'_'.$this->hash.'_th.'.$this->extension;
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
     * Gets the backdrop attribute for this image: the mustang's background, or none.
     *
     * @return string|null
     */
    public function getBackdropAttribute() {
        // The mustang's background goes behind this image, unless the owner turned it off when registering it
        return $this->show_background ? $this->mustang?->backdrop : null;
    }

    /**
     * Gets the URL of the model's thumbnail image.
     *
     * @return string
     */
    public function getThumbnailUrlAttribute() {
        return asset($this->imageDirectory.'/'.$this->thumbnailFileName).$this->versionTag;
    }

    /**
     * A tag that changes when the image is re-uploaded under the same file name, so browsers fetch the new one.
     *
     * @return string
     */
    public function getVersionTagAttribute() {
        return $this->updated_at ? '?v='.$this->updated_at->timestamp : '';
    }
}
