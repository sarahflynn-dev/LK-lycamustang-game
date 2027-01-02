<?php

namespace App\Models\Mustang;

use App\Facades\Notifications;
use App\Models\Currency\Currency;
use App\Models\Currency\CurrencyLog;
use App\Models\Gallery\GalleryMustang;
use App\Models\Item\Item;
use App\Models\Item\ItemLog;
use App\Models\Model;
use App\Models\Submission\Submission;
use App\Models\Submission\SubmissionMustang;
use App\Models\Trade;
use App\Models\Traits\HasWorldHome;
use App\Models\Traits\HasXp;
use App\Models\Traits\Likeable;
use App\Models\Traits\WearsEquipment;
use App\Models\User\User;
use App\Models\User\UserMustangLog;
use App\Services\GenoStudioManager;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\Rule;

class Mustang extends Model {
    use HasWorldHome, HasXp, Likeable, SoftDeletes, WearsEquipment;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'mustang_image_id', 'mustang_category_id', 'user_id',
        'owner_alias', 'number', 'slug', 'description', 'parsed_description',
        'is_sellable', 'is_tradeable', 'is_giftable',
        'sale_value', 'transferrable_at', 'is_visible',
        'is_gift_art_allowed', 'is_gift_writing_allowed', 'is_trading', 'sort',
        'is_geno', 'name', 'trade_id', 'owner_url',
        'breed', 'sex', 'temperament', 'genotype', 'phenotype', 'anomaly',
        'registered_name', 'height', 'registration_image_id',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'mustangs';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'transferrable_at' => 'datetime',
        // The sire's and dam's when a Geno got them, which decide what the Geno Studio can turn it into
        'parent_genotypes' => 'array',
    ];

    /**
     * The attributes left out when the model is turned into an array or JSON.
     *
     * @var array
     */
    protected $hidden = ['parent_genotypes'];

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Accessors to append to the model.
     *
     * @var array
     */
    public $appends = ['is_available'];

    /**
     * Validation rules for mustang creation.
     *
     * @var array
     */
    public static $createRules = [
        'mustang_category_id'   => 'required',
        'user_id'               => 'nullable',
        'number'                => 'required',
        'slug'                  => 'required|alpha_dash',
        'description'           => 'nullable',
        'sale_value'            => 'nullable|decimal:0,2',
        'image'                 => 'required|mimes:jpeg,jpg,gif,png|max:20480|dimensions:width=3840,height=2500',
        'owner_url'             => 'url|nullable',
        'breed'                 => 'nullable|string|max:100',
        'sex'                   => 'nullable|string|max:20',
        'temperament'           => 'nullable|string|max:20',
        'genotype'              => 'nullable|string|max:500',
        'phenotype'             => 'nullable|string|max:500',
        'anomaly'               => 'nullable|string|max:255',
    ];

    /**
     * Validation rules for mustang updating.
     *
     * @var array
     */
    public static $updateRules = [
        'mustang_category_id'   => 'required',
        'number'                => 'required',
        'slug'                  => 'required',
        'description'           => 'nullable',
        'sale_value'            => 'nullable|decimal:0,2',
        'image'                 => 'nullable|mimes:jpeg,jpg,gif,png|max:2048',
        'breed'                 => 'nullable|string|max:100',
        'sex'                   => 'nullable|string|max:20',
        'temperament'           => 'nullable|string|max:20',
        'genotype'              => 'nullable|string|max:500',
        'phenotype'             => 'nullable|string|max:500',
        'anomaly'               => 'nullable|string|max:255',
    ];

    /**
     * Validation rules for Genos.
     *
     * @var array
     */
    public static $genoRules = [
        'user_id'               => 'nullable',
        'number'                => 'nullable',
        'slug'                  => 'nullable',
        'description'           => 'nullable',
        'sale_value'            => 'nullable|decimal:0,2',
        'name'                  => 'required',
        // Genos can have any image, or none (a placeholder is used); the artwork size rules are for Mustangs only
        'image'                 => 'nullable|mimes:jpeg,jpg,gif,png,webp',
        'breed'                 => 'nullable|string|max:100',
        'sex'                   => 'nullable|string|max:20',
        'temperament'           => 'nullable|string|max:20',
        'genotype'              => 'nullable|string|max:500',
        'phenotype'             => 'nullable|string|max:500',
        'anomaly'               => 'nullable|string|max:255',
    ];

    /**
     * World Expansion type (see HasWorldHome).
     *
     * @return string
     */
    public function worldType() {
        return 'character';
    }

    /**
     * Validation rules for the names every mustang needs. Genos don't have them until they become mustangs.
     *
     * @param int|null $id the mustang being edited, if any
     *
     * @return array
     */
    public static function nameRules($id = null) {
        return [
            'name'            => 'required|string|max:100',
            // Owners choose the title through Registration, so a new mustang may not have one yet
            'registered_name' => ['nullable', 'string', 'max:100', Rule::unique('mustangs', 'registered_name')->ignore($id)->whereNull('deleted_at')],
        ];
    }

    /**
     * Validation rule for a mustang's height. It's optional while a Geno is being approved.
     *
     * @param bool $required
     *
     * @return array
     */
    public static function heightRules($required = true) {
        return ['height' => [$required ? 'required' : 'nullable', Rule::in(array_map('strval', array_keys(self::heights())))]];
    }

    /**
     * Gets every height a mustang can be, such as 15.2 => 15.2hh.
     *
     * @return array
     */
    public static function heights() {
        $range = config('lorekeeper.genetics.heights');
        $heights = [];
        for ($hands = (int) $range['min']; $hands <= (int) $range['max']; $hands++) {
            for ($inches = 0; $inches < 4; $inches++) {
                $height = $hands.'.'.$inches;
                if ((float) $height >= $range['min'] && (float) $height <= $range['max']) {
                    $heights[$height] = $height.'hh';
                }
            }
        }

        return $heights;
    }

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * Get the user who owns the mustang.
     */
    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the category the mustang belongs to.
     */
    public function category() {
        return $this->belongsTo(MustangCategory::class, 'mustang_category_id');
    }

    /**
     * Get the masterlist image of the mustang.
     */
    public function image() {
        return $this->belongsTo(MustangImage::class, 'mustang_image_id');
    }

    /**
     * Get the art approved through Registration. The base artwork stays the masterlist image.
     */
    public function registrationImage() {
        return $this->belongsTo(MustangImage::class, 'registration_image_id');
    }

    /**
     * Get all images associated with the mustang.
     *
     * @param mixed|null $user
     */
    public function images($user = null) {
        return $this->hasMany(MustangImage::class, 'mustang_id')->images($user);
    }

    /**
     * Get the user-editable profile data of the mustang.
     */
    public function profile() {
        return $this->hasOne(MustangProfile::class, 'mustang_id');
    }

    /**
     * Get the mustang's active design update.
     */
    public function designUpdate() {
        return $this->hasMany(MustangDesignUpdate::class, 'mustang_id');
    }

    /**
     * Get the trade this mustang is attached to.
     */
    public function trade() {
        return $this->belongsTo(Trade::class, 'trade_id');
    }

    /**
     * Get the mustang's associated gallery submissions.
     */
    public function gallerySubmissions() {
        return $this->hasMany(GalleryMustang::class, 'mustang_id');
    }

    /**
     * Get the mustang's items.
     */
    public function items() {
        return $this->belongsToMany(Item::class, 'mustang_items')->withPivot('count', 'data', 'updated_at', 'id', 'stack_name')->whereNull('mustang_items.deleted_at');
    }

    /**
     * Get the mustang's lineage.
     */
    public function lineage() {
        return $this->hasOne(MustangLineage::class, 'mustang_id');
    }

    /**
     * Get the changes made to this Geno in the Geno Studio.
     */
    public function genoEdits() {
        return $this->hasMany(GenoEdit::class, 'mustang_id')->orderByDesc('id');
    }

    /**********************************************************************************************

        SCOPES

    **********************************************************************************************/

    /**
     * Get the horse's energy, training and care.
     */
    public function horseState() {
        return $this->hasOne(\App\Models\Horse\HorseState::class, 'mustang_id');
    }

    /**
     * Whether this is a Group Horse: one that belongs to the LCRF, and that anyone can use.
     *
     * @return bool
     */
    public function getIsGroupHorseAttribute() {
        return !$this->is_geno && $this->category?->code == self::GROUP_CATEGORY;
    }

    /**
     * Scope a query to only include Group Horses, or to leave them out.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param bool                                  $isGroupHorse
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeGroupHorse($query, $isGroupHorse = true) {
        $category = MustangCategory::where('code', self::GROUP_CATEGORY)->select('id');

        return $isGroupHorse
            ? $query->where('is_geno', 0)->whereIn('mustang_category_id', $category)
            : $query->where(fn ($query) => $query->whereNull('mustang_category_id')->orWhereNotIn('mustang_category_id', $category));
    }

    /**
     * Scope a query to only include the horses a user can look after and play with: their own, visible, and not Genos,
     * Group Horses or in a trade.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param User                                  $user
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOwnHorses($query, $user) {
        return $query->where('user_id', $user->id)->where('is_geno', 0)->where('is_visible', 1)->whereNull('trade_id')->groupHorse(false);
    }

    /**
     * Scope a query to only include either mustangs of Genos.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param bool                                  $isGeno
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeGeno($query, $isGeno = false) {
        return $query->where('is_geno', $isGeno);
    }

    /**
     * Scope a query to only include visible mustangs.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param mixed|null                            $user
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeVisible($query, $user = null) {
        if ($user && $user->hasPower('manage_mustangs')) {
            return $query;
        }

        return $query->where('is_visible', 1);
    }

    /**
     * Scope a query to only include mustangs that the owners are interested in trading.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeTrading($query) {
        return $query->where('is_trading', 1);
    }

    /**
     * Scope a query to only include mustangs that can be traded.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeTradable($query) {
        return $query->where(function ($query) {
            $query->whereNull('transferrable_at')->orWhere('transferrable_at', '<', Carbon::now());
        })->where(function ($query) {
            $query->where('is_sellable', 1)->orWhere('is_tradeable', 1)->orWhere('is_giftable', 1);
        });
    }

    /**********************************************************************************************

        ACCESSORS

    **********************************************************************************************/

    /**
     * Get the mustang's availability for activities/transfer.
     *
     * @return bool
     */
    public function getIsAvailableAttribute() {
        if ($this->designUpdate()->active()->exists()) {
            return false;
        }
        if ($this->trade_id) {
            return false;
        }
        if (MustangTransfer::active()->where('mustang_id', $this->id)->exists()) {
            return false;
        }

        return true;
    }

    /**
     * Display the owner's name.
     * If the owner is not a registered user on the site, this displays the owner's dA name.
     *
     * @return string
     */
    public function getDisplayOwnerAttribute() {
        if ($this->user_id) {
            return $this->user->displayName;
        } else {
            return prettyProfileLink($this->owner_url);
        }
    }

    /**
     * Gets the mustang's code.
     * If this is a Geno, it will return the Geno's name.
     *
     * @return string
     */
    public function getSlugAttribute() {
        if ($this->is_geno) {
            // Bred Genos have a code (such as L-004); others go by their name
            return $this->attributes['slug'] ?? $this->name;
        } else {
            return $this->attributes['slug'];
        }
    }

    /**
     * Displays the mustang's name, linked to their mustang page.
     *
     * @return string
     */
    public function getDisplayNameAttribute() {
        return '<a href="'.$this->url.'" class="display-mustang">'.$this->fullName.'</a>';
    }

    /**
     * Get how far this mustang's lineage is restricted by its category, species or subtype.
     *
     * @return int
     */
    public function getLineageRestrictionAttribute() {
        return MustangLineageRestriction::levelFor($this);
    }

    /**
     * How many edits a Geno has used: changes in the Geno Studio, and the pending and approved claims it's attached to.
     * Drafts and rejected claims don't count.
     *
     * @return int
     */
    public function getGenoEditsUsedAttribute() {
        return Submission::where('geno_id', $this->id)->whereIn('status', ['Pending', 'Approved'])->count() + $this->genoEdits()->count();
    }

    /**
     * How many edits a Geno has left, out of GENO_EDITS.
     *
     * @return int
     */
    public function getGenoEditsLeftAttribute() {
        return max(0, self::GENO_EDITS - $this->genoEditsUsed);
    }

    /**
     * How a user can re-roll this Geno with an item, if it's theirs, has edits left and is free.
     *
     * @param User|null $user
     *
     * @return string|null "import" if it has no known ancestors, "foal" if both parents can be bred again, or null
     */
    public function rerollType($user) {
        if (!$user || !$this->is_geno || !$this->is_visible || $this->user_id != $user->id || $this->genoEditsLeft < 1 || !$this->isAvailable) {
            return null;
        }
        if (!$this->lineage?->hasAncestors) {
            return 'import';
        }

        return array_filter((new GenoStudioManager)->parents($this)) ? 'foal' : null;
    }

    /**
     * Get the mustang's full name: its code, then its name. Bred Genos go by their code.
     *
     * @return string
     */
    public function getFullNameAttribute() {
        if ($this->is_geno) {
            // Bred Genos go by their code, such as L-004
            return $this->slug;
        } else {
            return $this->slug.($this->name ? ': '.$this->name : '');
        }
    }

    /**
     * Gets the name staff can give a Geno from its ID: its code if it has one, such as L-004, or its number in its page's address.
     *
     * @return string
     */
    public function getAutoNameAttribute() {
        return ($this->attributes['slug'] ?? null) ?: 'Geno '.$this->id;
    }

    /**
     * Gets the fee for this mustang's next registration: the first one costs one amount, later ones another.
     *
     * @return array the currency, or null if none is set up, and the amount
     */
    public function getRegistrationFeeAttribute() {
        $amount = (int) \App\Facades\Settings::get($this->registration_image_id ? 'registration_fee_update' : 'registration_fee_first');

        return [Currency::where('is_user_owned', 1)->find(\App\Facades\Settings::get('registration_fee_currency')), max(0, $amount)];
    }

    /**
     * Gets the art shown on the mustang's page, in the order of the tabs under it. The first opens by default:
     * registration art, then custom art, then the base artwork. Only the base artwork shows anywhere else.
     *
     * @param User|null $user
     *
     * @return array
     */
    public function artTabs($user = null) {
        $tabs = [];
        $registration = $this->registrationImage;
        if ($registration && ($registration->is_visible || ($user && $user->hasPower('manage_mustangs')))) {
            $tabs['registration'] = [
                'label'    => 'Registration',
                'url'      => $registration->viewUrl($user),
                'credit'   => $registration->artists->map(fn ($artist) => $artist->displayLink())->implode(', '),
                // Behind registration art unless the owner turned it off when registering
                'backdrop' => $registration->backdrop,
            ];
        }
        if ($custom = $this->profile?->customArt) {
            // Linked artwork replaces the art completely, so the background doesn't go behind it
            $tabs['custom'] = ['label' => 'Custom Art', 'backdrop' => null] + $custom;
        }
        if ($this->image) {
            $tabs['base'] = [
                'label'    => 'Base Artwork',
                'url'      => $this->image->viewUrl($user),
                'credit'   => $this->image->artists->map(fn ($artist) => $artist->displayLink())->implode(', '),
                'full'     => $this->image->viewUrl($user) != $this->image->imageUrl,
                'backdrop' => $this->backdrop,
                // Equipped tack is drawn over the base artwork only. The top of the owner's list is drawn in front
                'layers'   => $this->canWear ? $this->equipment()->with('stack.item.tags')->get()->map(fn ($equipment) => $equipment->stack?->item?->tackImageUrl)->filter()->reverse()->values()->all() : [],
            ];
        }

        return $tabs;
    }

    /**
     * Gets the mustang's page's URL.
     *
     * @return string
     */
    public function getUrlAttribute() {
        if ($this->is_geno) {
            return url('geno/'.$this->id);
        } else {
            return url('mustang/'.$this->slug);
        }
    }

    /**
     * Gets the mustang's asset type for asset management.
     *
     * @return string
     */
    public function getAssetTypeAttribute() {
        return 'mustangs';
    }

    /**
     * Gets the mustang's log type for log creation.
     *
     * @return string
     */
    public function getLogTypeAttribute() {
        return 'Mustang';
    }

    /**********************************************************************************************

        OTHER FUNCTIONS

    **********************************************************************************************/

    /**
     * Checks if the mustang's owner has registered on the site and updates ownership accordingly.
     */
    public function updateOwner() {
        // Return if the mustang has an owner on the site already.
        if ($this->user_id) {
            return;
        }

        // Check if the owner has an account and update the mustang's user ID for them.
        $owner = checkAlias($this->owner_url);
        if (is_object($owner)) {
            $this->user_id = $owner->id;
            $this->owner_url = null;
            $this->save();

            $owner->settings->is_fto = 0;
            $owner->settings->save();
        }
    }

    /**
     * Get the mustang's held currencies.
     *
     * @param bool $showAll
     *
     * @return \Illuminate\Support\Collection
     */
    public function getCurrencies($showAll = false) {
        // Get a list of currencies that need to be displayed
        // On profile: only ones marked is_displayed
        // In bank: ones marked is_displayed + the ones the user has

        $owned = MustangCurrency::where('mustang_id', $this->id)->pluck('quantity', 'currency_id')->toArray();

        $currencies = Currency::where('is_mustang_owned', 1);
        if ($showAll) {
            $currencies->where(function ($query) use ($owned) {
                $query->where('is_displayed', 1)->orWhereIn('id', array_keys($owned));
            });
        } else {
            $currencies = $currencies->where('is_displayed', 1);
        }

        $currencies = $currencies->orderBy('sort_mustang', 'DESC')->get();

        foreach ($currencies as $currency) {
            $currency->quantity = $owned[$currency->id] ?? 0;
        }

        return $currencies;
    }

    /**
     * Get the mustang's held currencies as an array for select inputs.
     *
     * @return array
     */
    public function getCurrencySelect() {
        return MustangCurrency::where('mustang_id', $this->id)->leftJoin('currencies', 'mustang_currencies.currency_id', '=', 'currencies.id')->orderBy('currencies.sort_mustang', 'DESC')->get()->pluck('name_with_quantity', 'currency_id')->toArray();
    }

    /**
     * Get the mustang's currency logs.
     *
     * @param int $limit
     *
     * @return \Illuminate\Pagination\LengthAwarePaginator|\Illuminate\Support\Collection
     */
    public function getCurrencyLogs($limit = 10) {
        $mustang = $this;
        $query = CurrencyLog::with('currency')->where(function ($query) use ($mustang) {
            $query->with('sender.rank')->where('sender_type', 'Mustang')->where('sender_id', $mustang->id)->where('log_type', '!=', 'Staff Grant');
        })->orWhere(function ($query) use ($mustang) {
            $query->with('recipient.rank')->where('recipient_type', 'Mustang')->where('recipient_id', $mustang->id)->where('log_type', '!=', 'Staff Removal');
        })->orderBy('id', 'DESC');
        if ($limit) {
            return $query->take($limit)->get();
        } else {
            return $query->paginate(30);
        }
    }

    /**
     * Get the mustang's item logs.
     *
     * @param int $limit
     *
     * @return \Illuminate\Pagination\LengthAwarePaginator|\Illuminate\Support\Collection
     */
    public function getItemLogs($limit = 10) {
        $mustang = $this;

        $query = ItemLog::with('item')->where(function ($query) use ($mustang) {
            $query->with('sender.rank')->where('sender_type', 'Mustang')->where('sender_id', $mustang->id)->where('log_type', '!=', 'Staff Grant');
        })->orWhere(function ($query) use ($mustang) {
            $query->with('recipient.rank')->where('recipient_type', 'Mustang')->where('recipient_id', $mustang->id)->where('log_type', '!=', 'Staff Removal');
        })->orderBy('id', 'DESC');

        if ($limit) {
            return $query->take($limit)->get();
        } else {
            return $query->paginate(30);
        }
    }

    /**
     * Get the mustang's ownership logs.
     *
     * @return \Illuminate\Pagination\LengthAwarePaginator
     */
    public function getOwnershipLogs() {
        $query = UserMustangLog::with('sender.rank')->with('recipient.rank')->where('mustang_id', $this->id)->orderBy('id', 'DESC');

        return $query->paginate(30);
    }

    /**
     * Get the mustang's update logs.
     *
     * @return \Illuminate\Pagination\LengthAwarePaginator
     */
    public function getMustangLogs() {
        $query = MustangLog::with('sender.rank')->where('mustang_id', $this->id)->orderBy('id', 'DESC');

        return $query->paginate(30);
    }

    /**
     * Get submissions that the mustang has been included in.
     *
     * @return \Illuminate\Pagination\LengthAwarePaginator
     */
    public function getSubmissions() {
        return Submission::with('user.rank')->with('mission')->where('status', 'Approved')->whereIn('id', SubmissionMustang::where('mustang_id', $this->id)->pluck('submission_id')->toArray())->paginate(30);

        // Untested
        // $mustang = $this;
        // return Submission::where('status', 'Approved')->with(['mustangs' => function($query) use ($mustang) {
        //    $query->where('submission_mustangs.mustang_id', 1);
        // }])
        // ->whereHas('mustangs', function($query) use ($mustang) {
        //    $query->where('submission_mustangs.mustang_id', 1);
        // });
        // return Submission::where('status', 'Approved')->where('user_id', $this->id)->orderBy('id', 'DESC')->paginate(30);
    }

    /**
     * Notifies mustang's bookmarkers in case of a change.
     *
     * @param mixed $type
     */
    public function notifyBookmarkers($type) {
        // Bookmarkers will not be notified if the mustang is set to not visible
        if ($this->is_visible) {
            $column = null;
            switch ($type) {
                case 'BOOKMARK_TRADING':
                    $column = 'notify_on_trade_status';
                    break;
                case 'BOOKMARK_GIFTS':
                    $column = 'notify_on_gift_art_status';
                    break;
                case 'BOOKMARK_GIFT_WRITING':
                    $column = 'notify_on_gift_writing_status';
                    break;
                case 'BOOKMARK_OWNER':
                    $column = 'notify_on_transfer';
                    break;
                case 'BOOKMARK_IMAGE':
                    $column = 'notify_on_image';
                    break;
            }

            // The owner of the mustang themselves will not be notified, in the case that
            // they still have a bookmark on the mustang after it was transferred to them
            $bookmarkers = MustangBookmark::where('mustang_id', $this->id)->where('user_id', '!=', $this->user_id);
            if ($column) {
                $bookmarkers = $bookmarkers->where($column, 1);
            }

            $bookmarkers = User::whereIn('id', $bookmarkers->pluck('user_id')->toArray())->get();

            // This may have to be redone more efficiently in the case of large numbers of bookmarkers,
            // but since we're not expecting many users on the site to begin with it should be fine
            foreach ($bookmarkers as $bookmarker) {
                Notifications::create($type, $bookmarker, [
                    'mustang_url'  => $this->url,
                    'mustang_name' => $this->fullName,
                ]);
            }
        }
    }
    /**
     * The code of the Group Horse category.
     */
    public const GROUP_CATEGORY = 'G';
    /**
     * How many times a Geno can be edited, by claims or in the Geno Studio. After that, it needs a design.
     */
    public const GENO_EDITS = 3;
}
