<?php

namespace App\Models\Submission;

use App\Models\Character\Character;
use App\Models\Character\CharacterCategory;
use App\Models\Model;

class SubmissionCharacter extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'submission_id', 'character_id', 'character_category_id', 'is_awarded',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'submission_characters';

    /**
     * Get the submission the character is attached to.
     */
    public function submission() {
        return $this->belongsTo(Submission::class);
    }

    /**
     * Get the attached character.
     */
    public function character() {
        return $this->belongsTo(Character::class);
    }

    /**
     * Get the category the character is being placed in.
     */
    public function category() {
        return $this->belongsTo(CharacterCategory::class, 'character_category_id');
    }
}
