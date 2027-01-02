<?php

namespace App\Services;

use App\Facades\Notifications;
use App\Helpers\Genetics;
use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangBreeding;
use App\Models\Mustang\MustangCategory;
use App\Models\Species\Species;
use App\Models\Species\Subtype;
use App\Models\User\UserItem;
use Illuminate\Support\Facades\DB;

class BreedingManager extends Service {
    /**
     * How many foals the last breeding lost to Lethal White Syndrome.
     *
     * @var int
     */
    public $lost = 0;

    /**
     * Whether the last breeding used up any items.
     *
     * @var bool
     */
    public $usedItems = false;

    /**
     * How many breedings a horse has left this month.
     *
     * @param Mustang $mustang
     *
     * @return int
     */
    public static function slotsLeft($mustang) {
        // Group Horses can be bred as often as players have the item for it
        if ($mustang->isGroupHorse) {
            return PHP_INT_MAX;
        }
        // Staff can reset the owner's cooldowns, which gives back the slots used before then
        $since = now()->startOfMonth();
        $reset = $mustang->user?->settings?->cooldowns_reset_at;
        if ($reset && $reset->gt($since)) {
            $since = $reset;
        }
        $used = MustangBreeding::where('created_at', '>', $since)->where(fn ($query) => $query->where('sire_id', $mustang->id)->orWhere('dam_id', $mustang->id))->count();

        return max(0, self::slotsFor($mustang) - $used);
    }

    /**
     * How many breedings a horse gets each month.
     *
     * @param Mustang $mustang
     *
     * @return int
     */
    public static function slotsFor($mustang) {
        return self::SLOTS[$mustang->temperament] ?? self::SLOTS['Wild'];
    }

    /**
     * Everything the breeding form needs: the user's horses, with slots left, and their breeding items.
     *
     * @param \App\Models\User\User $user
     *
     * @return array
     */
    public function options($user) {
        $horses = $this->eligible($user)->get()->map(function ($mustang) {
            $mustang->slots_left = self::slotsLeft($mustang);
            $mustang->genes = Genetics::parse($mustang->genotype);

            return $mustang;
        });

        $items = UserItem::where('user_id', $user->id)->where('count', '>', 0)->with('item.tags')->get()
            ->filter(fn ($stack) => $stack->availableQuantity > 0 && self::tagOf($stack))
            ->each(fn ($stack) => $stack->breeding_tag = self::tagOf($stack))
            ->values();

        return [
            'stallions'  => $horses->where('sex', 'Stallion')->values(),
            'mares'      => $horses->where('sex', 'Mare')->values(),
            'items'      => $items,
            'groupItems' => collect(self::GROUP_TAGS)->map(fn ($tag) => $this->groupItems($user, $tag)->map(fn ($item) => ['id' => $item->id, 'name' => $item->name, 'left' => $item->owned])),
            'breedings'  => MustangBreeding::thisMonth()->where('user_id', $user->id)->with('sire', 'dam')->orderBy('id', 'DESC')->get(),
        ];
    }

    /**
     * Each breeding group's loci and alleles, for the form and for checking.
     *
     * @return array group => [locus => alleles]
     */
    public static function groups() {
        $loci = config('lorekeeper.genetics.loci');

        return array_map(function ($group) use ($loci) {
            $alleles = [];
            foreach ($group as $key => $value) {
                // Either a locus with all its alleles, or a locus => the alleles in this group
                if (is_array($value)) {
                    $alleles[$key] = $value;
                } else {
                    $alleles[$value] = $loci[$value];
                }
            }

            return $alleles;
        }, config('lorekeeper.genetics.breeding_groups'));
    }

    /**
     * Breeds a stallion and mare and grants the Genos. A foal with Lethal White Syndrome isn't born. If none are,
     * the breeding has failed: the items and slots are still used, and the user is notified.
     *
     * @param array                 $data sire_id, dam_id, group_item_id if a parent is a Group Horse, and items: up to two of [stack_id, gene]
     * @param \App\Models\User\User $user
     *
     * @return bool|\Illuminate\Support\Collection the Genos, empty if the breeding failed
     */
    public function breed($data, $user) {
        DB::beginTransaction();

        try {
            if ($user->isWildHerd) {
                throw new \Exception('You need an open Facility to breed.');
            }

            // Parents
            $sire = $this->eligible($user)->where('id', (int) ($data['sire_id'] ?? 0))->first();
            $dam = $this->eligible($user)->where('id', (int) ($data['dam_id'] ?? 0))->first();
            if (!$sire || !$dam) {
                throw new \Exception('Please pick a stallion and a mare. Each can be your own or a Group Horse.');
            }
            if ($sire->sex != 'Stallion' || $dam->sex != 'Mare') {
                throw new \Exception('The sire must be a stallion and the dam a mare.');
            }
            foreach ([$sire, $dam] as $parent) {
                if (!self::slotsLeft($parent)) {
                    throw new \Exception($parent->fullName.' has no breeding slots left this month. Slots reset on the 1st.');
                }
            }
            $sireGenes = Genetics::parse($sire->genotype);
            $damGenes = Genetics::parse($dam->genotype);
            if (!$sireGenes || !$damGenes) {
                throw new \Exception(($sireGenes ? $dam : $sire)->fullName.'\'s genotype can\'t be read, so it can\'t be bred. Please ask staff to check it.');
            }

            // Group Horses use up an item of their own, which doesn't count towards the two below
            $groupItem = null;
            if ($groupCount = (int) $sire->isGroupHorse + (int) $dam->isGroupHorse) {
                $tag = self::GROUP_TAGS[$groupCount];
                $choices = $this->groupItems($user, $tag);
                if ($choices->isEmpty()) {
                    throw new \Exception('You do not have any items to breed '.($groupCount == 2 ? 'two Group Horses' : 'a Group Horse').'.');
                }
                $groupItem = $choices->firstWhere('id', (int) ($data['group_item_id'] ?? 0));
                if (!$groupItem) {
                    throw new \Exception('Please pick which item to use for the Group Horse'.($groupCount == 2 ? 's' : '').'.');
                }
                HorseManager::spendItem($user, $groupItem->id, 'Used in Breeding', 'Used breeding '.$sire->fullName.' and '.$dam->fullName);
            }

            // Items
            [$stacks, $used] = $this->readItems($data['items'] ?? [], $user, $sire, $dam, $sireGenes, $damGenes);
            foreach ($stacks as $stack) {
                if (!(new InventoryManager)->debitStack($user, 'Used in Breeding', ['data' => 'Used breeding '.$sire->fullName.' and '.$dam->fullName], $stack, 1)) {
                    throw new \Exception('Failed to use '.$stack->item->name.'.');
                }
            }

            // Foals: Lyca Mustangs, numbered in the Lineaged (L) sequence, with a build from one of the parents
            $count = self::litterSize($used);
            $category = MustangCategory::where('code', self::CATEGORY_CODE)->first();
            if (!$category) {
                throw new \Exception('The Lineaged ('.self::CATEGORY_CODE.') category is missing, so Genos can\'t be numbered. Please let staff know.');
            }
            $speciesId = Species::where('name', config('lorekeeper.genetics.breed'))->value('id');
            $genos = collect();
            for ($i = 0; $i < $count; $i++) {
                $foal = $this->foal($sire, $dam, $sireGenes, $damGenes, $used);
                if (Genetics::isLethal(Genetics::parse($foal['genotype']))) {
                    continue;
                }

                $manager = new MustangManager;
                // The next number in the Lineaged sequence, counting deleted mustangs so no number is used twice
                $number = (int) Mustang::withTrashed()->where('mustang_category_id', $category->id)->max('number') + 1;
                $geno = $manager->createMustang([
                    'mustang_category_id' => $category->id,
                    'number'              => $number,
                    'slug'                => str_replace(['{category}', '{number}', '{year}'], [$category->code, str_pad($number, 3, '0', STR_PAD_LEFT), date('Y')], config('lorekeeper.settings.mustang_codes')),
                    'species_id'          => $speciesId,
                    'subtype_id'          => $foal['subtype_id'],
                    'user_id'             => $user->id,
                    'name'                => 'Geno',
                    'description'         => null,
                    'breed'               => config('lorekeeper.genetics.breed'),
                    'sex'                 => $foal['sex'],
                    'temperament'         => $foal['temperament'],
                    'genotype'            => $foal['genotype'],
                    'phenotype'           => null,
                    'anomaly'             => $foal['anomaly'],
                    'transferrable_at'    => null,
                    'is_sellable'         => true,
                    'is_tradeable'        => true,
                    'is_giftable'         => true,
                    'is_visible'          => true,
                    // The default Geno image, as when a Geno item is used
                    'use_cropper'      => 0,
                    'x0'               => null, 'x1' => null, 'y0' => null, 'y1' => null,
                    'image'            => null,
                    'thumbnail'        => null,
                    'artist_id'        => [null], 'artist_url' => [null],
                    'designer_id'      => [null], 'designer_url' => [null],
                    'feature_id'       => [null], 'feature_data' => [null],
                    'lineage'          => ['sire' => ['id' => $sire->id], 'dam' => ['id' => $dam->id]],
                    'lineage_autofill' => 1,
                ], $user, true);
                if (!$geno) {
                    throw new \Exception($manager->errors()->first() ?: 'The Geno couldn\'t be created.');
                }
                $genos->push($geno);
            }

            MustangBreeding::create([
                'user_id'  => $user->id,
                'sire_id'  => $sire->id,
                'dam_id'   => $dam->id,
                'items'    => array_merge(array_map(fn ($use) => ['item' => $use['item'], 'tag' => $use['tag'], 'gene' => $use['gene']], $used), $groupItem ? [['item' => $groupItem->name, 'tag' => self::GROUP_TAGS[$groupCount], 'gene' => null]] : []),
                'geno_ids' => $genos->pluck('id')->all(),
            ]);

            $this->lost = $count - $genos->count();
            $this->usedItems = $used || $groupItem;
            if ($genos->isEmpty()) {
                Notifications::create('BREEDING_FAILED', $user, ['items' => $this->usedItems ? ' Your items have been consumed.' : '']);
            }

            return $this->commitReturn($genos);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Draws foals a pair could have, the same way breeding does. Nothing is saved or used up.
     *
     * @param array $data as for breed()
     * @param User  $user
     *
     * @return array|bool each foal's sex, temperament, build, genotype, phenotype and anomaly
     */
    public function sample($data, $user) {
        try {
            if ($user->isWildHerd) {
                throw new \Exception('You need an open Facility to breed.');
            }
            $sire = $this->eligible($user)->where('id', (int) ($data['sire_id'] ?? 0))->where('sex', 'Stallion')->first();
            $dam = $this->eligible($user)->where('id', (int) ($data['dam_id'] ?? 0))->where('sex', 'Mare')->first();
            if (!$sire || !$dam) {
                throw new \Exception('Please pick a stallion and a mare first.');
            }
            $sireGenes = Genetics::parse($sire->genotype);
            $damGenes = Genetics::parse($dam->genotype);
            if (!$sireGenes || !$damGenes) {
                throw new \Exception(($sireGenes ? $dam : $sire)->fullName.'\'s genotype can\'t be read.');
            }
            [, $used] = $this->readItems($data['items'] ?? [], $user, $sire, $dam, $sireGenes, $damGenes);

            return array_map(function () use ($sire, $dam, $sireGenes, $damGenes, $used) {
                $foal = $this->foal($sire, $dam, $sireGenes, $damGenes, $used);

                return $foal + [
                    'isLethal'  => Genetics::isLethal(Genetics::parse($foal['genotype'])),
                    'phenotype' => Genetics::read($foal['genotype'])['phenotype'],
                    'build'     => Subtype::where('id', $foal['subtype_id'])->value('name'),
                ];
            }, range(1, self::litterSize($used)));
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return false;
    }

    /**
     * Draws one foal of two horses, with no items. Nothing is saved.
     *
     * @param Mustang $sire
     * @param Mustang $dam
     * @param array   $sireGenes
     * @param array   $damGenes
     *
     * @return array sex, temperament, subtype_id, genotype and anomaly
     */
    public function offspring($sire, $dam, $sireGenes, $damGenes) {
        // Only one that could be born
        for ($try = 0; $try < 200; $try++) {
            $foal = $this->foal($sire, $dam, $sireGenes, $damGenes, []);
            if (!Genetics::isLethal(Genetics::parse($foal['genotype']))) {
                return $foal;
            }
        }
        throw new \Exception('These parents can\'t have a healthy foal. Please let staff know.');
    }

    /**
     * The horses a user can breed: their own that aren't Genos or in a trade, and every visible Group Horse.
     *
     * @param \App\Models\User\User $user
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    private function eligible($user) {
        return Mustang::with('category')->where(fn ($query) => $query->ownHorses($user)->orWhere(fn ($query) => $query->groupHorse()->where('is_visible', 1)))->orderBy('sort', 'DESC')->orderBy('id');
    }

    /**
     * Lists the user's free items with a Group Horse tag.
     *
     * @param \App\Models\User\User $user
     * @param string                $tag
     *
     * @return \Illuminate\Support\Collection each item, with how many they have as "owned"
     */
    private function groupItems($user, $tag) {
        return UserItem::where('user_id', $user->id)->where('count', '>', 0)->whereHas('item.tags', fn ($query) => $query->where('tag', $tag)->where('is_active', 1))->with('item')->get()
            ->groupBy('item_id')->map(function ($stacks) {
                $item = $stacks->first()->item;
                $item->owned = $stacks->sum(fn ($stack) => max(0, $stack->availableQuantity));

                return $item;
            })->where('owned', '>', 0)->sortBy('name')->values();
    }

    /**
     * The breeding tag of an item stack, or null.
     *
     * @param UserItem $stack
     *
     * @return string|null
     */
    private static function tagOf($stack) {
        $active = $stack->item?->tags->where('is_active', 1)->pluck('tag')->all() ?? [];
        foreach (array_keys(self::TAGS) as $tag) {
            if (in_array($tag, $active)) {
                return $tag;
            }
        }

        return null;
    }

    /**
     * Checks the chosen items: at most two, with different tags, and a gene from a parent for each passing item.
     *
     * @param mixed $input
     * @param mixed $user
     * @param mixed $sire
     * @param mixed $dam
     * @param mixed $sireGenes
     * @param mixed $damGenes
     *
     * @return array the stacks, and what each one does
     */
    private function readItems($input, $user, $sire, $dam, $sireGenes, $damGenes) {
        $input = array_values(array_filter((array) $input, fn ($row) => !empty($row['stack_id'])));
        if (count($input) > 2) {
            throw new \Exception('You can use at most two items per breeding.');
        }

        $stacks = [];
        $used = [];
        foreach ($input as $row) {
            $stack = UserItem::where('user_id', $user->id)->where('id', (int) $row['stack_id'])->with('item.tags')->first();
            if (!$stack || $stack->availableQuantity < 1) {
                throw new \Exception('One of the items you picked isn\'t in your inventory.');
            }
            $tag = self::tagOf($stack);
            if (!$tag) {
                throw new \Exception($stack->item->name.' isn\'t a breeding item.');
            }
            if (in_array($tag, array_column($used, 'tag'))) {
                throw new \Exception('The two items must have different breeding tags.');
            }

            $gene = trim((string) ($row['gene'] ?? ''));
            $group = self::TAGS[$tag];
            if ($group == 'abnormalities') {
                $parentAnomalies = array_filter(array_map('trim', explode(',', $sire->anomaly.','.$dam->anomaly)));
                if ($gene === '' || !in_array($gene, $parentAnomalies, true)) {
                    throw new \Exception('Please pick an abnormality one of the parents has for '.$stack->item->name.'.');
                }
                $use = ['locus' => null, 'allele' => null];
            } elseif ($group) {
                [$locus, $allele] = array_pad(explode(':', $gene, 2), 2, '');
                if ($allele === 'n' || $allele === '') {
                    throw new \Exception('Please select which allele to pass on.');
                }
                if (!isset(self::groups()[$group][$locus]) || !in_array($allele, self::groups()[$group][$locus], true)) {
                    throw new \Exception($stack->item->name.' can only pass on '.$group.'.');
                }
                if (!in_array($allele, $sireGenes[$locus], true) && !in_array($allele, $damGenes[$locus], true)) {
                    throw new \Exception('Neither parent has '.$allele.' to pass on.');
                }
                // Two alleles on one locus can only both be passed on if they come from different parents
                foreach ($used as $other) {
                    if ($other['locus'] === $locus && !(in_array($allele, $sireGenes[$locus], true) && in_array($other['allele'], $damGenes[$locus], true)) && !(in_array($allele, $damGenes[$locus], true) && in_array($other['allele'], $sireGenes[$locus], true))) {
                        throw new \Exception($other['allele'].' and '.$allele.' share a locus, so they can only both be passed on if each parent has one of them.');
                    }
                }
                $use = ['locus' => $locus, 'allele' => $allele];
            } else {
                $gene = null;
                $use = ['locus' => null, 'allele' => null];
            }

            $stacks[] = $stack;
            $used[] = $use + ['item' => $stack->item->name, 'tag' => $tag, 'gene' => $gene];
        }

        if (in_array('twin', array_column($used, 'tag')) && in_array('triplet', array_column($used, 'tag'))) {
            throw new \Exception('Twin and Triplet items can\'t be used together.');
        }

        return [$stacks, $used];
    }

    /**
     * How many foals are born, from the items used.
     *
     * @param array $used
     *
     * @return int
     */
    private static function litterSize($used) {
        $tags = array_column($used, 'tag');

        return in_array('triplet', $tags) ? 3 : (in_array('twin', $tags) ? 2 : 1);
    }

    /**
     * Draws one foal: its genes, sex, temperament and abnormalities, with a build from one of the parents.
     *
     * @param Mustang $sire
     * @param Mustang $dam
     * @param array   $sireGenes
     * @param array   $damGenes
     * @param array   $used      the items, from readItems()
     *
     * @return array
     */
    private function foal($sire, $dam, $sireGenes, $damGenes, $used) {
        $builds = array_values(array_filter([$sire->image?->subtype_id, $dam->image?->subtype_id]));
        $wildParents = ($sire->temperament == 'Domestic' ? 0 : 1) + ($dam->temperament == 'Domestic' ? 0 : 1);
        $anomalies = [];
        foreach ($used as $use) {
            if ($use['tag'] == 'passing_abnormality') {
                $anomalies[] = $use['gene'];
            }
        }
        if (in_array('wildcard', array_column($used, 'tag'))) {
            $choices = array_values(array_diff(array_keys(config('lorekeeper.genetics.anomalies')), $anomalies));
            $anomalies[] = $choices[random_int(0, count($choices) - 1)];
        }

        return [
            'genotype'    => Genetics::write($this->roll($sireGenes, $damGenes, $used)),
            'subtype_id'  => $builds ? $builds[random_int(0, count($builds) - 1)] : null,
            'sex'         => random_int(0, 1) ? 'Stallion' : 'Mare',
            'temperament' => random_int(1, 100) <= self::WILD_CHANCE[$wildParents] ? 'Wild' : 'Domestic',
            'anomaly'     => $anomalies ? implode(', ', $anomalies) : null,
        ];
    }

    /**
     * Rolls one foal's genes: one random allele from each parent at every locus,
     * except that a guaranteed allele always comes from a parent that has it.
     *
     * @param array $sireGenes
     * @param array $damGenes
     * @param array $used      the items, with any guaranteed locus and allele
     *
     * @return array
     */
    private function roll($sireGenes, $damGenes, $used) {
        $guaranteed = [];
        foreach ($used as $use) {
            if ($use['locus']) {
                $guaranteed[$use['locus']][] = $use['allele'];
            }
        }

        $genes = [];
        foreach ($sireGenes as $locus => $sirePair) {
            $damPair = $damGenes[$locus];
            $fromSire = $sirePair[random_int(0, 1)];
            $fromDam = $damPair[random_int(0, 1)];

            if (count($guaranteed[$locus] ?? []) == 2) {
                // Two items on one locus, such as Roan and Merle: the foal gets one from each parent, which readItems() checked is possible
                [$fromSire, $fromDam] = $guaranteed[$locus];
            } elseif (isset($guaranteed[$locus]) && $fromSire !== $guaranteed[$locus][0] && $fromDam !== $guaranteed[$locus][0]) {
                $allele = $guaranteed[$locus][0];
                $carriers = array_values(array_filter(['sire', 'dam'], fn ($parent) => in_array($allele, $parent == 'sire' ? $sirePair : $damPair, true)));
                if ($carriers[random_int(0, count($carriers) - 1)] == 'sire') {
                    $fromSire = $allele;
                } else {
                    $fromDam = $allele;
                }
            }

            $genes[$locus] = Genetics::sortPair($locus, [$fromSire, $fromDam]);
        }

        return $genes;
    }
    /**
     * The chance a foal is Wild, by how many of its parents are Wild. Temperament isn't a gene.
     */
    public const WILD_CHANCE = [2 => 75, 1 => 50, 0 => 25];

    /**
     * The code of the category bred Genos are numbered in: Lineaged.
     */
    public const CATEGORY_CODE = 'L';
    /*
    |--------------------------------------------------------------------------
    | Breeding Manager
    |--------------------------------------------------------------------------
    |
    | Breeds a user's stallion and mare at their Facility, and grants the Genos.
    | Genes are inherited the Mendelian way: each parent passes one random allele
    | at every locus. Breeding items can guarantee an allele, or change the litter.
    |
    */

    /**
     * Breeding item tags, in the order an item's tag is looked for.
     * Passing tags name the genes they can pass: a group from config/lorekeeper/genetics.php, or the parents' abnormalities.
     */
    public const TAGS = [
        'passing_basecoat'    => 'dilutes',
        'passing_modifier'    => 'modifiers',
        'passing_mutation'    => 'mutations',
        'passing_abnormality' => 'abnormalities',
        'twin'                => null,
        'triplet'             => null,
        'wildcard'            => null,
    ];

    /**
     * The item tag needed to breed Group Horses, by how many of the parents are one.
     */
    public const GROUP_TAGS = [1 => 'group-horse-single', 2 => 'group-horse-pair'];

    /**
     * Each horse's breedings a month, by temperament. Anything else counts as wild.
     */
    public const SLOTS = ['Wild' => 1, 'Domestic' => 5];
}
