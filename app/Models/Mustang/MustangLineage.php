<?php

namespace App\Models\Mustang;

use App\Models\Model;

/**
 * Ported from the Character Lineages extension for Lorekeeper by Pure09 (DeeP-ci).
 */
class MustangLineage extends Model {
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'mustang_lineages';

    /**
     * Only LineageManager writes to this model, and it picks the columns itself.
     *
     * @var array
     */
    protected $guarded = ['id'];

    /**
     * Get the mustang this lineage belongs to.
     */
    public function mustang() {
        return $this->belongsTo(Mustang::class);
    }

    /**
     * Whether any ancestor is known.
     *
     * @return bool
     */
    public function getHasAncestorsAttribute() {
        foreach (array_keys(self::ANCESTORS) as $key) {
            if ($this[$key.'_id'] || $this[$key.'_name']) {
                return true;
            }
        }

        return false;
    }

    /**
     * Gets the ancestors a number of generations back (1 for parents, 2 for grandparents, and so on).
     *
     * @param int $generation
     *
     * @return array
     */
    public static function generation($generation) {
        return array_values(array_filter(array_keys(self::ANCESTORS), fn ($key) => substr_count($key, '_') === $generation - 1));
    }

    /**
     * Gets what to show for the parents and grandparents: a link, a plain name or "Unknown".
     *
     * @param self|null             $lineage
     * @param \App\Models\User\User $user
     *
     * @return array
     */
    public static function display($lineage, $user = null) {
        $keys = array_merge(self::generation(1), self::generation(2));
        $mustangs = $lineage ? Mustang::whereIn('id', array_filter(array_map(fn ($key) => $lineage[$key.'_id'], $keys)))->get()->keyBy('id') : collect();

        $display = [];
        foreach ($keys as $key) {
            $mustang = $lineage ? $mustangs->get($lineage[$key.'_id']) : null;
            if ($mustang) {
                // A hidden mustang's name and code stay hidden here too
                $canSee = $mustang->is_visible || ($user && $user->hasPower('manage_mustangs'));
                $display[$key] = $canSee ? $mustang->displayName : null;
            } else {
                $display[$key] = $lineage && $lineage[$key.'_name'] ? e($lineage[$key.'_name']) : null;
            }
        }

        return $display;
    }

    /**
     * Gets the mustangs descended from a mustang, a number of generations down.
     *
     * @param Mustang               $mustang
     * @param int                   $generation
     * @param \App\Models\User\User $user
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public static function descendants($mustang, $generation, $user = null) {
        $ids = self::where(function ($query) use ($mustang, $generation) {
            foreach (self::generation($generation) as $key) {
                $query->orWhere($key.'_id', $mustang->id);
            }
        })->select('mustang_id');

        return Mustang::visible($user)->whereIn('id', $ids)->orderBy('is_geno')->orderBy('id', 'DESC');
    }

    /**
     * Gets the mustangs that can be picked as an ancestor, by ID.
     * Those already in the given lineage are always included, so that saving can't drop them.
     *
     * @param self|null $lineage
     * @param int|null  $exceptId
     *
     * @return array
     */
    public static function ancestorOptions($lineage = null, $exceptId = null) {
        $restricted = MustangLineageRestriction::get()->groupBy('type')->map(fn ($group) => $group->pluck('type_id'));
        $current = $lineage ? array_filter(array_map(fn ($key) => $lineage[$key.'_id'], array_keys(self::ANCESTORS))) : [];

        $options = Mustang::where('is_geno', 0)->where(function ($query) use ($restricted, $current) {
            $query->whereIn('id', $current)->orWhere(function ($query) use ($restricted) {
                $query->where(fn ($query) => $query->whereNull('mustang_category_id')->orWhereNotIn('mustang_category_id', $restricted->get('category', [])))
                    ->whereDoesntHave('image', fn ($query) => $query->whereIn('species_id', $restricted->get('species', []))->orWhereIn('subtype_id', $restricted->get('subtype', [])));
            });
        });
        if ($exceptId) {
            $options->where('id', '!=', $exceptId);
        }

        return $options->orderBy('slug')->get()->pluck('fullName', 'id')->toArray();
    }
    /**
     * Every ancestor a lineage holds. The number of words is the number of generations back.
     */
    public const ANCESTORS = [
        'sire'           => 'Sire',
        'dam'            => 'Dam',
        'sire_sire'      => "Sire's Sire",
        'sire_dam'       => "Sire's Dam",
        'dam_sire'       => "Dam's Sire",
        'dam_dam'        => "Dam's Dam",
        'sire_sire_sire' => "Sire's Sire's Sire",
        'sire_sire_dam'  => "Sire's Sire's Dam",
        'sire_dam_sire'  => "Sire's Dam's Sire",
        'sire_dam_dam'   => "Sire's Dam's Dam",
        'dam_sire_sire'  => "Dam's Sire's Sire",
        'dam_sire_dam'   => "Dam's Sire's Dam",
        'dam_dam_sire'   => "Dam's Dam's Sire",
        'dam_dam_dam'    => "Dam's Dam's Dam",
    ];
}
