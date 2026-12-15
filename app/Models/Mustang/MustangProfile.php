<?php

namespace App\Models\Mustang;

use App\Models\Gallery\GallerySubmission;
use App\Models\Model;

class MustangProfile extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'mustang_id', 'text', 'parsed_text', 'link',
        'custom_art_type', 'custom_gallery_submission_id', 'custom_art_url', 'custom_art_credit',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'mustang_profiles';
    /**
     * The primary key of the model.
     *
     * @var string
     */
    public $primaryKey = 'mustang_id';

    /**
     * Validation rules for mustang profile updating.
     *
     * @var array
     */
    public static $rules = [
        'link'                         => 'url|nullable',
        'custom_art_type'              => 'nullable|in:none,gallery,link',
        'custom_gallery_submission_id' => 'required_if:custom_art_type,gallery|nullable|integer',
        'custom_art_url'               => ['required_if:custom_art_type,link', 'nullable', 'string', 'max:500', 'regex:#^https://\S+$#i'],
        'custom_art_credit'            => 'required_if:custom_art_type,link|nullable|string|max:100',
    ];

    /**
     * Messages for the custom art rules.
     *
     * @var array
     */
    public static $messages = [
        'custom_gallery_submission_id.required_if' => 'Please choose a Gallery piece for the custom art.',
        'custom_art_url.required_if'               => 'Please paste the address of the custom art.',
        'custom_art_url.regex'                     => 'The custom art link needs to start with https://.',
        'custom_art_credit.required_if'            => 'Please credit the artist of the custom art.',
    ];

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * Get the mustang this profile belongs to.
     */
    public function mustang() {
        return $this->belongsTo(Mustang::class, 'mustang_id');
    }

    /**
     * Gets the Gallery pieces that can be linked as custom art: accepted, visible pictures featuring this mustang.
     *
     * @return \Illuminate\Support\Collection
     */
    public function customArtChoices() {
        return GallerySubmission::visible()->whereNotNull('hash')
            ->whereHas('mustangs', fn ($query) => $query->where('mustang_id', $this->mustang_id))
            ->orderByDesc('created_at')->get();
    }

    /**
     * Gets the linked custom art, or null if there's none or the Gallery piece can no longer be shown.
     *
     * @return array|null with the picture's url, a credit (HTML) and, for links to other sites, external
     */
    public function getCustomArtAttribute() {
        if ($this->custom_art_type == 'gallery' && $this->custom_gallery_submission_id) {
            $submission = $this->customArtChoices()->firstWhere('id', $this->custom_gallery_submission_id);

            return $submission ? [
                'url'    => $submission->imageUrl,
                'credit' => $submission->credits.' ・ <a href="'.$submission->url.'">'.e($submission->title).'</a>',
            ] : null;
        }
        if ($this->custom_art_type == 'link' && $this->custom_art_url) {
            return ['url' => $this->custom_art_url, 'credit' => e($this->custom_art_credit), 'external' => true];
        }

        return null;
    }
}
