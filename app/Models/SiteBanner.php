<?php

namespace App\Models;

class SiteBanner extends Model {
    /**
     * The banners that can be uploaded, by key. Default is used wherever a banner isn't set.
     */
    public const KEYS = [
        'home'    => ['Home', 'Behind the welcome header on the Home page.'],
        'admin'   => ['Admin', 'Behind the header of the Admin Dashboard.'],
        'default' => ['Default', 'Used wherever a banner header has no banner of its own.'],
    ];

    /**
     * Which part of the image stays in view when the banner is cropped.
     */
    public const POSITIONS = [
        'top'    => 'Top',
        'center' => 'Center',
        'bottom' => 'Bottom',
    ];

    protected $fillable = ['key', 'image', 'position'];

    protected $attributes = [
        'image'    => null,
        'position' => 'center',
    ];

    protected $table = 'site_banners';

    public $timestamps = true;

    /**
     * Gets the banner saved for a key, or an empty one.
     *
     * @param string $key
     *
     * @return SiteBanner
     */
    public static function forKey($key) {
        return self::where('key', $key)->first() ?? new self(['key' => $key]);
    }

    /**
     * The banner to show for a key: its own image, else the default banner's, else none.
     *
     * @param string $key
     *
     * @return SiteBanner|null
     */
    public static function resolve($key) {
        $banners = self::whereIn('key', [$key, 'default'])->whereNotNull('image')->get()->keyBy('key');

        return $banners[$key] ?? $banners['default'] ?? null;
    }

    /**
     * Gets the URL of the banner image.
     *
     * @return string|null
     */
    public function getImageUrlAttribute() {
        return $this->image ? asset('images/banners/'.$this->image) : null;
    }

    /**
     * The CSS for the banner image.
     *
     * @return string
     */
    public function getCssAttribute() {
        return $this->image ? "background-image: url('".$this->imageUrl."'); background-position: center ".$this->position.';' : '';
    }
}
