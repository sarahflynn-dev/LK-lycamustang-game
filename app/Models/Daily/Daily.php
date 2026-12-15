<?php

namespace App\Models\Daily;

use App\Models\Currency\Currency;
use App\Models\Model;
use App\Models\User\UserCurrency;
use Carbon\Carbon;

class Daily extends Model {
    /*
    |--------------------------------------------------------------------------
    | Dailies (extension by Cylunny)
    |--------------------------------------------------------------------------
    |
    | A reward users can collect once per day, week, month or year, by clicking
    | a button or spinning a wheel.
    |
    */

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'sort', 'has_image', 'has_button_image', 'description', 'parsed_description', 'is_active', 'is_progressable', 'is_timed_daily', 'start_at', 'end_at', 'daily_timeframe',
        'progress_display', 'is_loop', 'is_streak', 'type', 'fee', 'currency_id',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'daily';

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'start_at' => 'datetime',
        'end_at'   => 'datetime',
    ];

    /**
     * Validation rules for creation.
     *
     * @var array
     */
    public static $createRules = [
        'name'        => 'required|unique:daily|between:3,100',
        'type'        => 'required|in:Button,Wheel',
        'description' => 'nullable',
        'fee'         => 'nullable|integer|min:0',
        'currency_id' => 'nullable|exists:currencies,id',
    ];

    /**
     * Validation rules for updating.
     *
     * @var array
     */
    public static $updateRules = [
        'name'             => 'required|between:3,100',
        'description'      => 'nullable',
        'image'            => 'nullable|mimes:png',
        'button_image'     => 'nullable|mimes:png',
        'wheel_image'      => 'nullable|mimes:png',
        'stopper_image'    => 'nullable|mimes:png',
        'background_image' => 'nullable|mimes:png,jpg,jpeg',
        'fee'              => 'nullable|integer|min:0',
        'currency_id'      => 'nullable|exists:currencies,id',
        'daily_timeframe'  => 'nullable|in:daily,weekly,monthly,yearly',
        'progress_display' => 'nullable|in:none,hidden,all',
        'start_at'         => 'nullable|date',
        'end_at'           => 'nullable|date',
        'step.*'           => 'nullable|integer|min:0',
        'quantity.*'       => 'nullable|integer|min:1',
        'size'             => 'nullable|integer|between:100,1000',
        'segment_number'   => 'nullable|integer|between:1,36',
        'text_fontsize'    => 'nullable|integer|between:6,72',
        'alignment'        => 'nullable|in:center,left,right',
        'text_orientation' => 'nullable|in:curved,vertical,horizontal',
    ];

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * Get the rewards attached to this daily.
     */
    public function rewards() {
        return $this->hasMany(DailyReward::class, 'daily_id');
    }

    /**
     * Get the timers attached to this daily.
     */
    public function timers() {
        return $this->hasMany(DailyTimer::class, 'daily_id');
    }

    /**
     * Get the wheel (wheel dailies only).
     */
    public function wheel() {
        return $this->hasOne(DailyWheel::class, 'daily_id');
    }

    /**
     * Get the fee currency (if any).
     */
    public function currency() {
        return $this->belongsTo(Currency::class, 'currency_id');
    }

    /**********************************************************************************************

        SCOPES

    **********************************************************************************************/

    /**
     * Scope a query to dailies users can see. Staff who edit data see all of them.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param \App\Models\User\User|null            $user
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeVisible($query, $user = null) {
        if ($user && $user->hasPower('edit_data')) {
            return $query;
        }

        return $query->where('is_active', 1);
    }

    /**********************************************************************************************

        ACCESSORS

    **********************************************************************************************/

    /**
     * Displays the daily's name, linked to its page.
     *
     * @return string
     */
    public function getDisplayNameAttribute() {
        return '<a href="'.$this->url.'" class="display-shop">'.e($this->name).'</a>';
    }

    /**
     * Gets the file directory containing the model's images.
     *
     * @return string
     */
    public function getImageDirectoryAttribute() {
        return 'images/data/dailies';
    }

    /**
     * Gets the path to the file directory containing the model's images.
     *
     * @return string
     */
    public function getDailyImagePathAttribute() {
        return public_path($this->imageDirectory);
    }

    /**
     * Gets the file name of the daily's image.
     *
     * @return string
     */
    public function getDailyImageFileNameAttribute() {
        return $this->id.'-image.png';
    }

    /**
     * Gets the file name of the button's image.
     *
     * @return string
     */
    public function getButtonImageFileNameAttribute() {
        return $this->id.'-button-image.png';
    }

    /**
     * Gets the URL of the daily's image.
     *
     * @return string|null
     */
    public function getDailyImageUrlAttribute() {
        if (!$this->has_image) {
            return null;
        }

        return asset($this->imageDirectory.'/'.$this->dailyImageFileName);
    }

    /**
     * Gets the URL of the button's image.
     *
     * @return string|null
     */
    public function getButtonImageUrlAttribute() {
        if (!$this->has_button_image) {
            return null;
        }

        return asset($this->imageDirectory.'/'.$this->buttonImageFileName);
    }

    /**
     * Gets the URL of the daily's page.
     *
     * @return string
     */
    public function getUrlAttribute() {
        return url(__('dailies.dailies').'/'.$this->id);
    }

    /**
     * Gets the URL of the daily's page (the original's name for it).
     *
     * @return string
     */
    public function getViewUrlAttribute() {
        return $this->url;
    }

    /**
     * Gets the highest reward step.
     *
     * @return int
     */
    public function getMaxStepAttribute() {
        $max = $this->rewards->max('step');

        return $max > 0 ? $max : 1;
    }

    /**
     * Gets when the current period started (today, this week, month or year).
     *
     * @return Carbon
     */
    public function getPeriodStartAttribute() {
        $now = Carbon::now();

        return match ($this->daily_timeframe) {
            'yearly'  => $now->startOfYear(),
            'monthly' => $now->startOfMonth(),
            'weekly'  => $now->startOfWeek(Carbon::SUNDAY),
            default   => $now->startOfDay(),
        };
    }

    /**
     * Gets when the next period starts.
     *
     * @return Carbon
     */
    public function getNextDateAttribute() {
        return $this->shiftPeriod($this->periodStart, 1);
    }

    /**
     * Gets when the previous period started.
     *
     * @return Carbon
     */
    public function getPreviousPeriodStartAttribute() {
        return $this->shiftPeriod($this->periodStart, -1);
    }

    /**
     * Words for how often the reward can be collected.
     *
     * @return string
     */
    public function getTimeframeTextAttribute() {
        return [
            'daily'   => 'once a day',
            'weekly'  => 'once a week',
            'monthly' => 'once a month',
            'yearly'  => 'once a year',
        ][$this->daily_timeframe] ?? 'once a day';
    }

    /**
     * Whether the daily charges a fee.
     *
     * @return bool
     */
    public function getHasFeeAttribute() {
        return $this->currency_id && $this->fee > 0 && $this->currency;
    }

    /**********************************************************************************************

        OTHER FUNCTIONS

    **********************************************************************************************/

    /**
     * Whether the user has enough currency to pay the fee.
     *
     * @param \App\Models\User\User $user
     *
     * @return bool
     */
    public function canAfford($user) {
        if (!$this->hasFee) {
            return true;
        }

        return (int) UserCurrency::where('user_id', $user->id)->where('currency_id', $this->currency_id)->value('quantity') >= $this->fee;
    }

    /**
     * Moves a date by a number of periods.
     *
     * @param Carbon $date
     * @param int    $count
     *
     * @return Carbon
     */
    private function shiftPeriod($date, $count) {
        return match ($this->daily_timeframe) {
            'yearly'  => $date->copy()->addYears($count),
            'monthly' => $date->copy()->addMonthsNoOverflow($count),
            'weekly'  => $date->copy()->addWeeks($count),
            default   => $date->copy()->addDays($count),
        };
    }

    /**
     * The timeframes a daily can use.
     *
     * @var array
     */
    public const TIMEFRAMES = ['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'yearly' => 'Yearly'];
}
