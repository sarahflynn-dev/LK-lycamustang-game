<?php

namespace App\Models\Mustang;

use App\Models\Model;
use App\Models\User\User;

class MustangLog extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'mustang_id', 'sender_id', 'sender_alias', 'recipient_id', 'recipient_alias',
        'log', 'log_type', 'data', 'change_log', 'sender_url', 'recipient_url',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'mustang_log';
    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**********************************************************************************************

        RELATIONS

    **********************************************************************************************/

    /**
     * Get the user who initiated the logged action.
     */
    public function sender() {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * Get the user who received the logged action.
     */
    public function recipient() {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    /**
     * Get the mustang that is the target of the action.
     */
    public function mustang() {
        return $this->belongsTo(Mustang::class);
    }

    /**********************************************************************************************

        ACCESSORS

    **********************************************************************************************/

    /**
     * Displays the recipient's alias if applicable.
     *
     * @return string
     */
    public function getDisplayRecipientAliasAttribute() {
        if ($this->recipient_url) {
            return prettyProfileLink($this->recipient_url);
        } else {
            return '---';
        }
    }

    /**
     * Retrieves the changed data as an associative array.
     *
     * @return array
     */
    public function getChangedDataAttribute() {
        return json_decode($this->change_log, true);
    }
}
