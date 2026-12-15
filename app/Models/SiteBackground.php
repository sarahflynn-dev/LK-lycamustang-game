<?php

namespace App\Models;

class SiteBackground extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'image', 'behavior', 'is_fixed', 'fill', 'color_1', 'color_2', 'angle',
    ];

    /**
     * The model's default values. These match the table's defaults.
     *
     * @var array
     */
    protected $attributes = [
        'image'    => null,
        'behavior' => 'cover',
        'is_fixed' => 1,
        'fill'     => 'none',
        'color_1'  => '#ffefd6',
        'color_2'  => '#b2501f',
        'angle'    => 180,
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'site_backgrounds';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'is_fixed' => 'boolean',
    ];

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Gets the site's background. There is only ever one.
     *
     * @return SiteBackground
     */
    public static function current() {
        return self::first() ?? new self;
    }

    /**
     * Gets the URL of the background image.
     *
     * @return string|null
     */
    public function getImageUrlAttribute() {
        return $this->image ? asset('images/'.$this->image) : null;
    }

    /**
     * Checks if there is anything to display.
     *
     * @return bool
     */
    public function getIsActiveAttribute() {
        return $this->image || $this->fill != 'none';
    }

    /**
     * Gets the inline CSS for the background. The image sits on top of the color.
     *
     * @return string
     */
    public function getCssAttribute() {
        $layers = [];
        if ($this->image) {
            [, $size, $repeat, $position] = self::BEHAVIORS[$this->behavior];
            $layers[] = "url('".$this->imageUrl."') ".$position.' / '.$size.' '.$repeat;
        }
        if ($this->fill == 'linear') {
            $layers[] = 'linear-gradient('.$this->angle.'deg, '.$this->color_1.', '.$this->color_2.')';
        } elseif ($this->fill == 'radial') {
            $layers[] = 'radial-gradient(circle at center, '.$this->color_1.', '.$this->color_2.')';
        }

        return ($layers ? 'background: '.implode(', ', $layers).'; ' : '')
            .'background-color: '.($this->fill == 'solid' ? $this->color_1 : '#ffffff').';';
    }
    /**
     * How the background image can be placed. Each entry holds the name shown
     * in the admin panel and the CSS size, repeat and position it stands for.
     */
    public const BEHAVIORS = [
        'cover'   => ['Fill (crop to cover the page)', 'cover', 'no-repeat', 'center'],
        'contain' => ['Fit (show the whole image)', 'contain', 'no-repeat', 'center'],
        'stretch' => ['Stretch (may distort the image)', '100% 100%', 'no-repeat', 'center'],
        'center'  => ['Center (original size)', 'auto', 'no-repeat', 'center'],
        'top'     => ['Top center (original size)', 'auto', 'no-repeat', 'top center'],
        'tile'    => ['Tile', 'auto', 'repeat', 'top left'],
        'tile-x'  => ['Tile across only', 'auto', 'repeat-x', 'top left'],
        'tile-y'  => ['Tile down only', 'auto', 'repeat-y', 'top left'],
    ];

    /**
     * The color styles that can be used with, or instead of, an image.
     */
    public const FILLS = [
        'none'   => 'Default (white)',
        'solid'  => 'Solid color',
        'linear' => 'Linear gradient',
        'radial' => 'Radial gradient',
    ];
}
