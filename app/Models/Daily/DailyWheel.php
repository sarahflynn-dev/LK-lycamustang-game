<?php

namespace App\Models\Daily;

use App\Models\Model;

class DailyWheel extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'daily_id', 'wheel_extension', 'background_extension', 'stopper_extension', 'size', 'alignment', 'segment_number', 'segment_style', 'text_orientation', 'text_fontsize',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'daily_wheels';

    /**
     * Get the daily.
     */
    public function daily() {
        return $this->belongsTo(Daily::class, 'daily_id');
    }

    /**********************************************************************************************

        ACCESSORS

    **********************************************************************************************/

    /**
     * Gets the file directory containing the wheel's images.
     *
     * @return string
     */
    public function getImageDirectoryAttribute() {
        return 'images/data/dailies/wheels';
    }

    /**
     * Gets the path to the file directory containing the wheel's images.
     *
     * @return string
     */
    public function getImagePathAttribute() {
        return public_path($this->imageDirectory);
    }

    /**
     * @return string
     */
    public function getWheelFileNameAttribute() {
        return $this->id.'-wheel_image.'.$this->wheel_extension;
    }

    /**
     * @return string
     */
    public function getStopperFileNameAttribute() {
        return $this->id.'-stopper_image.'.$this->stopper_extension;
    }

    /**
     * @return string
     */
    public function getBackgroundFileNameAttribute() {
        return $this->id.'-background_image.'.$this->background_extension;
    }

    /**
     * @return string|null
     */
    public function getWheelUrlAttribute() {
        return $this->wheel_extension ? asset($this->imageDirectory.'/'.$this->wheelFileName) : null;
    }

    /**
     * @return string
     */
    public function getStopperUrlAttribute() {
        return $this->stopper_extension ? asset($this->imageDirectory.'/'.$this->stopperFileName) : asset('images/dailies/stopper.png');
    }

    /**
     * @return string|null
     */
    public function getBackgroundUrlAttribute() {
        return $this->background_extension ? asset($this->imageDirectory.'/'.$this->backgroundFileName) : null;
    }

    /**
     * The segments' colours and text, as saved.
     *
     * @return array
     */
    public function getSegmentStylesAttribute() {
        return json_decode($this->attributes['segment_style'] ?? '[]', true) ?: [];
    }

    /**
     * The segments in the form the wheel script wants, one per segment.
     *
     * @return array
     */
    public function getWheelSegmentsAttribute() {
        $styles = $this->segmentStyles;
        $palette = ['#c8553d', '#f2d0a4', '#8a9a5b', '#e9c46a', '#7d6f67', '#f4a261', '#588157', '#ffe8d6'];
        $segments = [];
        for ($i = 0; $i < $this->segment_number; $i++) {
            $segments[] = [
                'fillStyle' => ($styles[$i]['fillStyle'] ?? null) ?: $palette[$i % count($palette)],
                'text'      => (string) ($styles[$i]['text'] ?? ''),
            ];
        }

        return $segments;
    }

    /**
     * Bootstrap margin classes for the wheel's alignment.
     *
     * @return string
     */
    public function marginAlignment() {
        return match ($this->alignment) {
            'left'  => 'mr-auto ml-lg-5 ml-0',
            'right' => 'ml-auto mr-lg-5 mr-0',
            default => 'm-auto',
        };
    }
}
