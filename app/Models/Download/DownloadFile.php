<?php

namespace App\Models\Download;

use App\Models\Model;

class DownloadFile extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'download_id', 'label', 'name', 'stored_name', 'extension', 'size', 'download_count',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'download_files';

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Gets the base this file belongs to.
     */
    public function download() {
        return $this->belongsTo(Download::class);
    }

    /**
     * Gets where the file is kept, inside storage/app.
     *
     * @return string
     */
    public function getStoredPathAttribute() {
        return self::PATH.'/'.$this->stored_name;
    }

    /**
     * Gets the URL that downloads the file.
     *
     * @return string
     */
    public function getUrlAttribute() {
        return url('downloads/file/'.$this->id);
    }

    /**
     * Gets the file's type and size, such as "PSD, 12.4 MB".
     *
     * @return string
     */
    public function getDetailsAttribute() {
        return strtoupper($this->extension).', '.self::readableSize($this->size);
    }

    /**
     * Writes a size in bytes as KB or MB, with a space that doesn't break onto a new line.
     *
     * @param int $bytes
     *
     * @return string
     */
    public static function readableSize($bytes) {
        return $bytes < 1024 * 1024 ? max(1, round($bytes / 1024))."\u{A0}KB" : round($bytes / 1024 / 1024, 1)."\u{A0}MB";
    }

    /**
     * Where the files are kept, inside storage/app. Browsers can't open them there.
     */
    public const PATH = 'downloads';
}
