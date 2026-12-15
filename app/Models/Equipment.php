<?php

namespace App\Models;

use App\Models\User\UserItem;

class Equipment extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'wearer_type', 'wearer_id', 'user_item_id', 'sort', 'is_background',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'equipment';

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Get the inventory stack the item is from.
     */
    public function stack() {
        return $this->belongsTo(UserItem::class, 'user_item_id')->withTrashed();
    }

    /**
     * Get the mustang or character wearing the item.
     *
     * @return Character\Character|Mustang\Mustang|null
     */
    public function getWearerAttribute() {
        return self::findWearer($this->wearer_type, $this->wearer_id);
    }

    /**
     * Finds a mustang or character that can wear equipment.
     *
     * @param string|null     $type
     * @param int|string|null $id
     *
     * @return Character\Character|Mustang\Mustang|null
     */
    public static function findWearer($type, $id) {
        $wearers = config('lorekeeper.equipment.wearers');
        if (!is_string($type) || !isset($wearers[$type]) || !is_numeric($id)) {
            return null;
        }
        $wearer = $wearers[$type]['model']::find($id);

        return $wearer && $wearer->canWear ? $wearer : null;
    }
}
