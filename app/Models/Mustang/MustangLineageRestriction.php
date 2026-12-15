<?php

namespace App\Models\Mustang;

use App\Models\Model;

/**
 * Stops a category, species, subtype or rarity from having descendants, or any lineage at all.
 */
class MustangLineageRestriction extends Model {
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'type', 'type_id', 'level',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'mustang_lineage_restrictions';

    /**
     * Gets the restriction set on a category, species, subtype or rarity.
     *
     * @param string   $type
     * @param int|null $id
     *
     * @return int
     */
    public static function levelOf($type, $id) {
        return $id ? (int) self::where('type', $type)->where('type_id', $id)->value('level') : self::NONE;
    }

    /**
     * Sets the restriction on a category, species, subtype or rarity.
     * Nothing changes if no level was submitted.
     *
     * @param string   $type
     * @param int      $id
     * @param int|null $level
     */
    public static function setLevel($type, $id, $level) {
        if ($level === null) {
            return;
        }
        if (in_array((int) $level, [self::NO_DESCENDANTS, self::NO_LINEAGE], true)) {
            self::updateOrCreate(['type' => $type, 'type_id' => $id], ['level' => (int) $level]);
        } else {
            self::where('type', $type)->where('type_id', $id)->delete();
        }
    }

    /**
     * Gets the strictest restriction that applies to a mustang. Genos can't have descendants.
     *
     * @param Mustang $mustang
     *
     * @return int
     */
    public static function levelFor($mustang) {
        $level = self::where(function ($query) use ($mustang) {
            foreach ([
                'category' => $mustang->mustang_category_id,
                'rarity'   => $mustang->rarity_id,
                'species'  => $mustang->image->species_id ?? null,
                'subtype'  => $mustang->image->subtype_id ?? null,
            ] as $type => $id) {
                $query->orWhere(fn ($query) => $query->where('type', $type)->where('type_id', $id));
            }
        })->max('level');

        return max((int) $level, $mustang->is_geno ? self::NO_DESCENDANTS : self::NONE);
    }
    public const NONE = 0;
    public const NO_DESCENDANTS = 1;
    public const NO_LINEAGE = 2;
}
