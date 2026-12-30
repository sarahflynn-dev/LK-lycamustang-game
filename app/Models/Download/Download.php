<?php

namespace App\Models\Download;

use App\Models\Model;

class Download extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'section', 'description', 'artist', 'preview', 'is_visible', 'sort',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'downloads';

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Where preview pictures are kept, inside the public folder.
     */
    public const PREVIEW_PATH = 'images/downloads';

    /**
     * Gets the files that can be downloaded.
     */
    public function files() {
        return $this->hasMany(DownloadFile::class)->orderBy('id');
    }

    /**
     * Scopes to the order they're shown in.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSorted($query) {
        return $query->orderByDesc('sort')->orderBy('id');
    }

    /**
     * Scopes to those a user can see. Drafts are only for staff who can edit them.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param \App\Models\User\User|null            $user
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeVisible($query, $user = null) {
        return $user && $user->hasPower('edit_pages') ? $query : $query->where('is_visible', 1);
    }

    /**
     * Gets the URL of the preview picture.
     *
     * @return string|null
     */
    public function getPreviewUrlAttribute() {
        return $this->preview ? asset(self::PREVIEW_PATH.'/'.$this->preview) : null;
    }

    /**
     * Gets the admin edit URL.
     *
     * @return string
     */
    public function getAdminUrlAttribute() {
        return url('admin/downloads/edit/'.$this->id);
    }

    /**
     * Gets the power required to edit this model.
     *
     * @return string
     */
    public function getAdminPowerAttribute() {
        return 'edit_pages';
    }
}
