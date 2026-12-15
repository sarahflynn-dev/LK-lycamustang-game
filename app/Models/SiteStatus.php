<?php

namespace App\Models;

class SiteStatus extends Model {
    /**
     * The Bootstrap alert styles the banner can use.
     */
    public const STYLES = [
        'info'      => 'Info',
        'success'   => 'Success',
        'warning'   => 'Warning',
        'danger'    => 'Danger',
        'secondary' => 'Secondary',
        'light'     => 'Light',
        'dark'      => 'Dark',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'is_active', 'style', 'message', 'link',
    ];

    /**
     * The model's default values. These match the table's defaults.
     *
     * @var array
     */
    protected $attributes = [
        'is_active' => 0,
        'style'     => 'info',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'site_statuses';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Gets the site's status banner. There is only ever one.
     *
     * @return SiteStatus
     */
    public static function current() {
        return self::first() ?? new self;
    }
}
