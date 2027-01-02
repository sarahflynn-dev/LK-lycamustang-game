<?php

namespace App\Services;

use App\Helpers\Genetics;
use App\Models\Feature\Feature;
use App\Models\Mustang\GenoPreset;
use App\Models\Rarity;
use App\Models\Species\Species;
use App\Models\Species\Subtype;
use Illuminate\Support\Facades\DB;

class GenoGenerator extends Service {
    /**
     * Trait name => how rare it is, once looked up.
     *
     * @var array|null
     */
    private $rarities;

    /**
     * Grants random Genos from a preset.
     *
     * @param GenoPreset            $preset
     * @param int                   $quantity
     * @param \App\Models\User\User $user
     *
     * @return bool|\Illuminate\Support\Collection
     */
    public function grantPreset($preset, $quantity, $user) {
        DB::beginTransaction();

        try {
            $genos = collect();
            for ($i = 0; $i < min($quantity, self::MAX_QUANTITY); $i++) {
                if (!$geno = $this->grant($this->draw($preset->limits), $user)) {
                    throw new \Exception($this->errors()->first() ?: 'The Geno couldn\'t be created.');
                }
                $genos->push($geno);
            }

            return $this->commitReturn($genos);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Creates a Geno for a user.
     *
     * @param array                 $draw sex, temperament, subtype_id, genotype, phenotype and anomalies
     * @param \App\Models\User\User $user
     *
     * @return \App\Models\Mustang\Mustang|bool
     */
    public function grant($draw, $user) {
        $manager = new MustangManager;
        $geno = $manager->createMustang([
            'user_id'      => $user->id,
            'name'         => 'Geno',
            'description'  => null,
            'breed'        => config('lorekeeper.genetics.breed'),
            'species_id'   => Species::where('name', config('lorekeeper.genetics.breed'))->value('id'),
            'subtype_id'   => $draw['subtype_id'],
            'sex'          => $draw['sex'],
            'temperament'  => $draw['temperament'],
            'genotype'     => $draw['genotype'],
            'phenotype'    => $draw['phenotype'],
            'anomaly'      => $draw['anomalies'] ? implode(', ', $draw['anomalies']) : null,
            'is_visible'   => 1,
            'is_giftable'  => 1,
            'is_tradeable' => 1,
            'is_sellable'  => 1,
            'artist_id'    => [], 'artist_url' => [],
            'designer_id'  => [], 'designer_url' => [],
            'feature_id'   => [], 'feature_data' => [],
        ], $user, true);
        if (!$geno) {
            $this->setError('error', $manager->errors()->first() ?: 'The Geno couldn\'t be created.');
        }

        return $geno;
    }

    /**
     * Draws a random horse within the limits.
     *
     * @param array $limits rarity (the sort number of the rarest coat, or null for any), markings, mutations, anomalies, temperament
     *
     * @return array
     */
    public function draw($limits) {
        $genes = [];

        // Base coat, then the dilutes that make one of the charted coats
        $genes['extension'] = [['E', 'E'], ['E', 'e'], ['e', 'e']][random_int(0, 2)];
        $genes['agouti'] = [['A', 'A'], ['A', 'a'], ['a', 'a']][random_int(0, 2)];
        $coats = $this->coats($limits['rarity'] ?? null);
        foreach ($coats[$this->pick(array_keys($coats))] as $locus => $pair) {
            $genes[$locus] = $pair;
        }

        // Markings and mutations: anywhere from none to the most allowed
        foreach ($this->pickMany(self::MARKINGS, random_int(0, $limits['markings'] ?? 0)) as $trait) {
            $this->add($genes, self::MARKINGS[$trait]);
            if ($trait == 'Appaloosa' && random_int(0, 2)) {
                $this->add($genes, ['pattern' => random_int(0, 1) ? 'PATN1' : 'PATN2']);
            }
        }
        foreach ($this->pickMany(self::MUTATIONS, random_int(0, $limits['mutations'] ?? 0)) as $trait) {
            $this->add($genes, self::MUTATIONS[$trait]);
        }
        $anomalies = $this->pickMany(config('lorekeeper.genetics.anomalies'), random_int(0, $limits['anomalies'] ?? 0));

        $result = Genetics::read(Genetics::write($genes));
        if ($result['errors']) {
            throw new \Exception('The random Geno couldn\'t be read: '.$result['errors'][0]);
        }

        return $this->build($limits['temperament'] ?? null) + ['genotype' => $result['genotype'], 'phenotype' => $result['phenotype'], 'anomalies' => $anomalies];
    }

    /**
     * Draws a random genotype with exactly these counts.
     *
     * @param array $counts from measure(). A coat that isn't charted counts as the rarest
     *
     * @return string
     */
    public function drawExact($counts) {
        $rarities = array_map(fn ($name) => $this->rarityOf($name), array_combine($names = array_keys($this->coats(null)), $names));
        $rarity = $counts['rarity'] ?? max($rarities);
        $names = array_keys(array_filter($rarities, fn ($sort) => $sort === $rarity));

        // Some traits can't be on the same horse, so a draw that loses one is made again
        for ($try = 0; $try < 200; $try++) {
            $genes = [
                'extension' => [['E', 'E'], ['E', 'e'], ['e', 'e']][random_int(0, 2)],
                'agouti'    => [['A', 'A'], ['A', 'a'], ['a', 'a']][random_int(0, 2)],
            ];
            $genes = $this->coats(null)[$this->pick($names)] + $genes;
            foreach ($this->pickMany(self::MARKINGS, $counts['markings']) as $trait) {
                $this->add($genes, self::MARKINGS[$trait]);
                if ($trait == 'Appaloosa' && random_int(0, 2)) {
                    $this->add($genes, ['pattern' => random_int(0, 1) ? 'PATN1' : 'PATN2']);
                }
            }
            foreach ($this->pickMany(self::MUTATIONS, $counts['mutations']) as $trait) {
                $this->add($genes, self::MUTATIONS[$trait]);
            }
            $result = Genetics::read(Genetics::write($genes));
            $drawn = $result['errors'] ? null : $this->measure($result['genotype']);
            if ($drawn && $drawn['rarity'] === $rarity && $drawn['markings'] == $counts['markings'] && $drawn['mutations'] == $counts['mutations']) {
                return $result['genotype'];
            }
        }
        throw new \Exception('This Geno couldn\'t be re-rolled. Please let staff know.');
    }

    /**
     * Gets a rarity's name.
     *
     * @param int|null $sort
     *
     * @return string|null
     */
    public function rarityName($sort) {
        return $sort === null ? null : Rarity::where('sort', $sort)->value('name');
    }

    /**
     * Lists what a custom Geno can be made of.
     *
     * @param array $limits as for draw()
     *
     * @return array bases, coats, markings, mutations, anomalies and builds, each ready for a menu
     */
    public function customChoices($limits) {
        $names = fn ($names) => array_combine($names, $names);
        $markings = array_diff(array_keys(self::MARKINGS), ['Appaloosa']);
        sort($markings);
        $mutations = array_keys(self::MUTATIONS);
        sort($mutations);
        $species = Species::where('name', config('lorekeeper.genetics.breed'))->value('id');

        return [
            'bases'     => $names(array_keys(self::BASES)),
            'coats'     => ['Base Color' => 'None (the base color)'] + $names(array_keys($this->coats($limits['rarity'] ?? null))),
            'markings'  => $names($markings) + ['Appaloosa' => array_combine(array_keys(self::APPALOOSAS), array_keys(self::APPALOOSAS))],
            'mutations' => $names($mutations),
            'anomalies' => $names(array_keys(config('lorekeeper.genetics.anomalies'))),
            'builds'    => Subtype::where('species_id', $species)->orderBy('sort', 'DESC')->pluck('name', 'id')->all(),
        ];
    }

    /**
     * Makes the horse a player designed. Throws if it isn't allowed. The same design always gives the same genes.
     *
     * @param array $data   sex, temperament, subtype_id, base, coat, markings, mutations and anomalies
     * @param array $limits as for draw()
     *
     * @return array as from draw()
     */
    public function custom($data, $limits) {
        $choices = $this->customChoices($limits);
        $choices['markings'] = array_merge(array_diff_key($choices['markings'], ['Appaloosa' => 1]), $choices['markings']['Appaloosa']);
        $one = function ($field, $list, $name) use ($data) {
            $value = $data[$field] ?? null;
            if (!is_scalar($value) || !isset($list[$value])) {
                throw new \Exception('Please pick a '.$name.'.');
            }

            return $value;
        };
        $many = function ($field, $name) use ($data, $choices, $limits) {
            $values = array_values(array_filter((array) ($data[$field] ?? []), fn ($value) => $value !== null && $value !== ''));
            foreach ($values as $value) {
                if (!is_string($value) || !isset($choices[$field][$value])) {
                    throw new \Exception('One of the '.$name.' isn\'t available.');
                }
            }
            if (count($values) != count(array_unique($values))) {
                throw new \Exception('Please pick each of the '.$name.' only once.');
            }
            if (count($values) > $limits[$field]) {
                throw new \Exception('You can pick up to '.$limits[$field].' '.$name.'.');
            }

            return $values;
        };

        $result = [
            'sex'         => $one('sex', ['Stallion' => 1, 'Mare' => 1], 'sex'),
            'temperament' => $one('temperament', ['Wild' => 1, 'Domestic' => 1], 'temperament'),
            'subtype_id'  => (int) $one('subtype_id', $choices['builds'], 'build'),
        ];
        $genes = self::BASES[$one('base', $choices['bases'], 'base')];
        foreach ($this->coats($limits['rarity'] ?? null)[$one('coat', $choices['coats'], 'coat color')] as $locus => $pair) {
            // One copy is enough to show, except for Cream, Pearl and Mushroom, where the coat says how many
            $genes[$locus] = in_array($locus, ['cream', 'mushroom']) ? $pair : ['n', end($pair)];
        }

        $markings = $many('markings', 'markings and modifiers');
        $mutations = $many('mutations', 'mutations');
        $result['anomalies'] = $many('anomalies', 'abnormalities');
        if (count(array_intersect($markings, array_keys(self::APPALOOSAS))) > 1) {
            throw new \Exception('A Geno can only have one kind of Appaloosa.');
        }
        if (in_array('Primal', $mutations) && !in_array('Dun', $markings)) {
            throw new \Exception('Primal only shows with Dun, so please pick Dun as a modifier too.');
        }
        foreach (['Merle', 'Tortoiseshell', 'Striped'] as $trait) {
            if (in_array($trait, $mutations) && !in_array('Roan', $markings)) {
                throw new \Exception($trait.' only shows with Roan, so please pick Roan as a modifier too.');
            }
        }
        if (in_array('Striped', $mutations) && !in_array('Merle', $mutations)) {
            throw new \Exception('Striped only shows with Merle and Roan, so please pick Merle as a mutation too.');
        }
        foreach ($markings as $trait) {
            if (isset(self::APPALOOSAS[$trait])) {
                $genes = self::APPALOOSAS[$trait] + $genes;
            } else {
                $this->addShown($genes, self::MARKINGS[$trait]);
            }
        }
        foreach ($mutations as $trait) {
            $this->addShown($genes, self::MUTATIONS[$trait]);
        }

        $read = Genetics::read(Genetics::write($genes));
        if ($read['errors']) {
            throw new \Exception('That design doesn\'t work: '.$read['errors'][0]);
        }

        return $result + ['genotype' => $read['genotype'], 'phenotype' => $read['phenotype']];
    }

    /**
     * Draws the parts of a horse that aren't genes: its sex, build and temperament.
     *
     * @param string|null $temperament
     *
     * @return array
     */
    public function build($temperament = null) {
        $species = Species::where('name', config('lorekeeper.genetics.breed'))->value('id');

        return [
            'sex'         => random_int(0, 1) ? 'Stallion' : 'Mare',
            'temperament' => $temperament ?: (random_int(0, 1) ? 'Wild' : 'Domestic'),
            'subtype_id'  => Subtype::where('species_id', $species)->inRandomOrder()->value('id'),
        ];
    }

    /**
     * Counts what a genotype holds, to compare it with a set of limits.
     *
     * @param string $genotype
     *
     * @return array|null coat (its trait), rarity (its sort number, or null if it isn't charted), markings and mutations; null if it can't be read
     */
    public function measure($genotype) {
        $genes = Genetics::parse($genotype);
        if (!$genes) {
            return null;
        }
        $has = fn ($locus, $allele) => in_array($allele, $genes[$locus] ?? [], true);
        $count = fn ($traits) => array_keys(array_filter($traits, fn ($gene) => $has(key($gene), current($gene))));

        $markings = $count(self::MARKINGS);
        // The pattern genes belong to Appaloosa, and still count when they're only carried
        if (!in_array('Appaloosa', $markings) && ($has('pattern', 'PATN1') || $has('pattern', 'PATN2'))) {
            $markings[] = 'Appaloosa';
        }

        // A single Mushroom is only carried, so the coat is measured without it
        if ($genes['mushroom'] != ['msf', 'msf']) {
            $genes['mushroom'] = ['n', 'n'];
        }

        $coat = null;
        foreach ($this->coats(null) as $name => $pairs) {
            $matches = true;
            foreach (array_keys(array_intersect_key($genes, array_flip(config('lorekeeper.genetics.breeding_groups.dilutes')))) as $locus) {
                $shown = array_values(array_diff($genes[$locus], ['n']));
                $wanted = array_values(array_diff($pairs[$locus] ?? [], ['n']));
                sort($shown);
                sort($wanted);
                // One or two copies of a dilute look the same, except for Cream and Pearl
                $matches = $matches && ($locus == 'cream' ? $shown == $wanted : (bool) $shown == (bool) $wanted);
            }
            if ($matches) {
                $coat = $name;
                break;
            }
        }
        // A single Pearl is only carried, so it's measured as the coat that shows
        if (!$coat && $genes['cream'] && count(array_keys($genes['cream'], 'prl')) == 1 && !$has('cream', 'Cr')) {
            return ['markings' => count($markings), 'mutations' => count($count(self::MUTATIONS))] + $this->measure(Genetics::write(['cream' => ['n', 'n']] + $genes));
        }

        return ['coat' => $coat, 'rarity' => $coat ? $this->rarityOf($coat) : null, 'markings' => count($markings), 'mutations' => count($count(self::MUTATIONS))];
    }

    /**
     * Adds a gene to a design with as many copies as it needs to show. A second gene on the same locus takes the other copy.
     *
     * @param array $genes
     * @param array $gene  locus => allele
     */
    private function addShown(&$genes, $gene) {
        $locus = key($gene);
        $allele = current($gene);
        if (isset($genes[$locus])) {
            $other = array_values(array_diff($genes[$locus], ['n']))[0];
            $genes[$locus] = Genetics::sortPair($locus, [$other, $allele]);
        } else {
            $genes[$locus] = in_array($allele, self::RECESSIVE) ? [$allele, $allele] : ['n', $allele];
        }
    }

    /**
     * Lists the charted coats up to a rarity, with the dilute genes each one needs.
     *
     * @param int|null $maxRarity
     *
     * @return array trait => [locus => pair]
     */
    private function coats($maxRarity) {
        $loci = config('lorekeeper.genetics.loci');
        $coats = [];
        foreach (['Base Color' => ''] + config('lorekeeper.genetics.chart') as $name => $code) {
            $name = trim(str_replace('(Ch)', '', $name));
            $rarity = $this->rarityOf($name);
            if ($maxRarity !== null && ($rarity === null || $rarity > $maxRarity)) {
                continue;
            }

            $pairs = [];
            foreach (array_filter(explode(' ', $code)) as $gene) {
                // "Cr_" is one or two copies, except for Cream, where two copies is another coat
                $isOpen = str_ends_with($gene, '_');
                $gene = rtrim($gene, '_');
                if ($gene == 'msfmsf') {
                    $pairs['mushroom'] = ['msf', 'msf'];
                    continue;
                }
                if (in_array($gene, ['CrCr', 'Crprl', 'prlprl'])) {
                    $pairs['cream'] = ['CrCr' => ['Cr', 'Cr'], 'Crprl' => ['Cr', 'prl'], 'prlprl' => ['prl', 'prl']][$gene];
                    continue;
                }
                $locus = collect($loci)->search(fn ($alleles) => in_array($gene, $alleles, true));
                $pairs[$locus] = [$isOpen && $gene != 'Cr' && random_int(1, 4) == 1 ? $gene : 'n', $gene];
            }
            $coats[$name] = $pairs;
        }

        return $coats ?: ['Base Color' => []];
    }

    /**
     * How rare a trait is, from the site's Traits.
     *
     * @param string $trait
     *
     * @return int|null the rarity's sort number, or null if it isn't known
     */
    private function rarityOf($trait) {
        if ($this->rarities === null) {
            $this->rarities = Feature::query()->join('rarities', 'rarities.id', '=', 'features.rarity_id')->pluck('rarities.sort', 'features.name')->all();
            $sorts = Rarity::pluck('sort', 'name');
            foreach (config('lorekeeper.genetics.rarities') as $rarity => $traits) {
                foreach ($traits as $name) {
                    if (isset($sorts[$rarity])) {
                        $this->rarities[$name] ??= $sorts[$rarity];
                    }
                }
            }
        }

        return $this->rarities[$trait] ?? null;
    }

    /**
     * Picks one trait. Rarer ones come up less often.
     *
     * @param array $traits
     *
     * @return string
     */
    private function pick($traits) {
        $traits = array_values($traits);
        $weights = array_map(fn ($trait) => [0 => 9, 1 => 3][$this->rarityOf($trait) ?? 0] ?? 1, $traits);
        $roll = random_int(1, array_sum($weights));
        foreach ($weights as $key => $weight) {
            $roll -= $weight;
            if ($roll <= 0) {
                return $traits[$key];
            }
        }
    }

    /**
     * Picks several different traits.
     *
     * @param array $traits keyed by name
     * @param int   $count
     *
     * @return array
     */
    private function pickMany($traits, $count) {
        $picked = [];
        $left = array_keys($traits);
        while (count($picked) < $count && $left) {
            $picked[] = $trait = $this->pick($left);
            $left = array_diff($left, [$trait]);
        }

        return $picked;
    }

    /**
     * Adds a gene: one copy most of the time, or two unless that's lethal. If its locus is already taken, it goes on the other copy.
     *
     * @param array $genes
     * @param array $gene  locus => allele
     */
    private function add(&$genes, $gene) {
        $locus = key($gene);
        $allele = current($gene);
        if (isset($genes[$locus])) {
            $other = array_values(array_diff($genes[$locus], ['n']))[0];
            $genes[$locus] = Genetics::sortPair($locus, [$other, $allele]);

            return;
        }
        $isLethal = Genetics::isLethal([$locus => [$allele, $allele]]);
        $genes[$locus] = !$isLethal && random_int(1, 4) == 1 ? [$allele, $allele] : ['n', $allele];
    }
    /*
    |--------------------------------------------------------------------------
    | Geno Generator
    |--------------------------------------------------------------------------
    |
    | Draws random Genos within a set of limits, and grants them. The limits are:
    | the rarest base coat, and the most markings (white markings and modifiers
    | together), mutations and abnormalities. Carried genes count as well, so a
    | Geno never hides more than its limits allow.
    |
    */

    /**
     * The most Genos one reward can give at once.
     */
    public const MAX_QUANTITY = 10;

    /**
     * The base colors a custom Geno can start from.
     */
    private const BASES = [
        'Chestnut' => ['extension' => ['e', 'e'], 'agouti' => ['a', 'a']],
        'Bay'      => ['extension' => ['E', 'e'], 'agouti' => ['A', 'a']],
        'Black'    => ['extension' => ['E', 'e'], 'agouti' => ['a', 'a']],
    ];

    /**
     * The kinds of Appaloosa a custom Geno can have.
     */
    private const APPALOOSAS = [
        'Snowflake'    => ['leopard' => ['n', 'Lp']],
        'Varnish Roan' => ['leopard' => ['Lp', 'Lp']],
        'Leopard'      => ['leopard' => ['n', 'Lp'], 'pattern' => ['n', 'PATN1']],
        'Blanket'      => ['leopard' => ['n', 'Lp'], 'pattern' => ['n', 'PATN2']],
        'Fewspot'      => ['leopard' => ['Lp', 'Lp'], 'pattern' => ['PATN1', 'PATN1']],
        'Snowcap'      => ['leopard' => ['Lp', 'Lp'], 'pattern' => ['PATN2', 'PATN2']],
    ];

    /**
     * The alleles that need two copies to show.
     */
    private const RECESSIVE = ['f', 't', 'rl', 'trt'];

    /**
     * Each marking: trait => the genes that can show it. Appaloosa patterns are one marking.
     */
    private const MARKINGS = [
        'Grey'           => ['grey' => 'G'],
        'Silver'         => ['silver' => 'Z'],
        'Flaxen'         => ['flaxen' => 'f'],
        'Sooty'          => ['sooty' => 'Sty'],
        'Pangare'        => ['pangare' => 'P'],
        'Dun'            => ['dun' => 'D'],
        'Roan'           => ['roan' => 'R'],
        'Tobiano'        => ['tobiano' => 'T'],
        'Sabino'         => ['sabino' => 'Sb'],
        'Overo'          => ['overo' => 'O'],
        'Dominant White' => ['white' => 'W'],
        'Appaloosa'      => ['leopard' => 'Lp'],
    ];

    /**
     * Each mutation: trait => the gene that shows it.
     */
    private const MUTATIONS = [
        'Tinted'        => ['tinted' => 't'],
        'Primal'        => ['dun' => 'Pr'],
        'Rosal'         => ['rosal' => 'rl'],
        'Holstein'      => ['holstein' => 'Hn'],
        'Shepard'       => ['shepard' => 'Sh'],
        'Osprey'        => ['osprey' => 'Osp'],
        'Peony'         => ['peony' => 'Py'],
        'Monarch'       => ['monarch' => 'Kb'],
        'Carto'         => ['carto' => 'Ct'],
        'Merle'         => ['roan' => 'Mr'],
        'Striped'       => ['distribution' => 'Str'],
        'Tortoiseshell' => ['distribution' => 'trt'],
    ];
}
