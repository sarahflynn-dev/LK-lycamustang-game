<?php

namespace App\Models\Gallery;

use App\Models\Character\Character;
use App\Models\Model;
use App\Models\Mustang\Mustang;
use App\Models\User\User;

class GalleryXp extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'gallery_submission_id', 'data', 'total', 'status', 'staff_id',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'gallery_submission_xp';

    /**
     * The attributes that should be cast to native types.
     *
     * data holds:
     *   characters - type (mustang or handler), id, and choices by field id
     *   shared     - choices by field id
     *   addons     - type and id of who it's for, stack_id, item_id, name and xp
     * A choice has the option's id, name and xp as they were when it was picked.
     *
     * @var array
     */
    protected $casts = [
        'data' => 'array',
    ];

    /**
     * Whether the model contains timestamps to be saved and updated.
     *
     * @var string
     */
    public $timestamps = true;

    /**
     * Get the submission the XP is for.
     */
    public function submission() {
        return $this->belongsTo(GallerySubmission::class, 'gallery_submission_id');
    }

    /**
     * Get the staff member who gave or denied the XP.
     */
    public function staff() {
        return $this->belongsTo(User::class, 'staff_id');
    }

    /**
     * Works out what each character earns. This is the only place XP is added up.
     *
     * @param array $data
     *
     * @return array each character's type, id, choices and addons, with own, shared, addon and total XP
     */
    public static function calculate($data) {
        $shared = array_sum(array_column($data['shared'] ?? [], 'xp'));

        return array_map(function ($character) use ($data, $shared) {
            $addons = array_values(array_filter($data['addons'] ?? [], fn ($addon) => $addon['type'] == $character['type'] && $addon['id'] == $character['id']));
            $own = array_sum(array_column($character['choices'], 'xp'));

            return $character + [
                'addons' => $addons,
                'own'    => $own,
                'shared' => $shared,
                'total'  => $own + $shared + array_sum(array_column($addons, 'xp')),
            ];
        }, array_values($data['characters'] ?? []));
    }

    /**
     * Gets what each character earns, with the character itself. Deleted characters have no model.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getRowsAttribute() {
        $rows = collect(self::calculate($this->data));
        $models = [
            'mustang' => Mustang::whereIn('id', $rows->where('type', 'mustang')->pluck('id'))->get()->keyBy('id'),
            'handler' => Character::whereIn('id', $rows->where('type', 'handler')->pluck('id'))->get()->keyBy('id'),
        ];

        return $rows->map(fn ($row) => $row + ['model' => $models[$row['type']]->get($row['id'])]);
    }

    /**
     * Gets the XP one character earns from the piece, or null if it isn't earning any.
     *
     * @param string $type
     * @param int    $id
     *
     * @return int|null
     */
    public function xpFor($type, $id) {
        foreach (self::calculate($this->data) as $row) {
            if ($row['type'] == $type && $row['id'] == $id) {
                return $row['total'];
            }
        }

        return null;
    }
}
