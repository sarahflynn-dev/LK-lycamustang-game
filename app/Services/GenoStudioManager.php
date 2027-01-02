<?php

namespace App\Services;

use App\Facades\Notifications;
use App\Helpers\Genetics;
use App\Models\Feature\Feature;
use App\Models\Mustang\GenoEdit;
use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangFeature;
use App\Models\Sales\SalesMustang;
use App\Models\Species\Subtype;
use App\Models\User\User;
use App\Models\User\UserItem;
use Illuminate\Support\Facades\DB;

class GenoStudioManager extends Service {
    /**
     * Whether the last re-roll was lost to Lethal White Syndrome.
     *
     * @var bool
     */
    public $isLost = false;

    /**
     * Lists every allele with the trait it belongs to, for menus.
     *
     * @return array "locus:allele" => name
     */
    public static function alleles() {
        $traits = ['Cr' => 'Cream', 'prl' => 'Pearl', 'Ch' => 'Champagne', 'E' => 'Black base', 'e' => 'Red base', 'A' => 'Agouti', 'a' => 'No agouti'];
        foreach (config('lorekeeper.genetics.guide') as $group) {
            foreach ($group as $trait => $guide) {
                foreach (explode(', ', $guide[0]) as $allele) {
                    $traits[$allele] = $trait;
                }
            }
        }
        $list = [];
        foreach (config('lorekeeper.genetics.loci') as $locus => $alleles) {
            foreach ($alleles as $allele) {
                $list[$locus.':'.$allele] = $allele.' ('.($traits[$allele] ?? ucfirst($locus)).')';
            }
        }

        return $list;
    }

    /**
     * Lists the abnormalities, for menus.
     *
     * @return array
     */
    public static function anomalies() {
        $names = array_keys(config('lorekeeper.genetics.anomalies'));

        return array_combine($names, $names);
    }

    /**
     * Lists the items a user has free that change Genos.
     *
     * @param User   $user
     * @param string $tag
     *
     * @return \Illuminate\Support\Collection each item, with how many they have as "owned"
     */
    public function items($user, $tag = 'geno-studio') {
        return UserItem::where('user_id', $user->id)->where('count', '>', 0)
            ->whereHas('item.tags', fn ($query) => $query->where('tag', $tag)->where('is_active', 1))
            ->with('item.tags')->get()->groupBy('item_id')->map(function ($stacks) {
                $item = $stacks->first()->item;
                $item->owned = $stacks->sum(fn ($stack) => max(0, $stack->availableQuantity));

                return $item;
            })->where('owned', '>', 0)->sortBy('name')->values();
    }

    /**
     * Works out what an item would do to a Geno, without changing anything.
     *
     * @param Mustang $geno
     * @param int     $itemId
     * @param User    $user
     *
     * @return array|bool before and after; or for changes left to chance, notes about what could happen
     */
    public function preview($geno, $itemId, $user) {
        try {
            $this->checkGeno($geno, $user);
            $tag = $this->tag($itemId, $user);
            $result = $this->result($geno, $tag);

            return $result + ['token' => $this->token($geno, $tag), 'before' => $this->describe($geno)];
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return false;
    }

    /**
     * Uses an item on a Geno.
     *
     * @param Mustang $geno
     * @param int     $itemId
     * @param string  $token  from the preview, so what's applied is what the player saw
     * @param User    $user
     *
     * @return bool|GenoEdit
     */
    public function apply($geno, $itemId, $token, $user) {
        DB::beginTransaction();

        try {
            User::where('id', $user->id)->lockForUpdate()->first();
            $geno = Mustang::where('id', $geno->id)->lockForUpdate()->first();
            $this->checkGeno($geno, $user);
            $tag = $this->tag($itemId, $user);
            if (!is_string($token) || !hash_equals($this->token($geno, $tag), $token)) {
                throw new \Exception('Something changed since you saw the preview. Please check it again before you confirm.');
            }
            $before = $this->describe($geno);
            $after = $this->result($geno, $tag, true)['after'];

            return $this->commitReturn($this->save($geno, $tag->item, $before, $after, $user, 'Geno Studio'));
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Uses an item to re-roll a Geno. One with no lineage is drawn like a new random import, and one with parents becomes
     * a new foal of theirs. A foal with Lethal White Syndrome is removed.
     *
     * @param Mustang $geno
     * @param int     $itemId
     * @param User    $user
     *
     * @return bool|GenoEdit check $isLost for whether the Geno was removed
     */
    public function rerollWithItem($geno, $itemId, $user) {
        DB::beginTransaction();

        try {
            User::where('id', $user->id)->lockForUpdate()->first();
            $geno = Mustang::where('id', $geno->id)->lockForUpdate()->first();
            if (!$type = $geno?->rerollType($user)) {
                throw new \Exception('This Geno can\'t be re-rolled. It needs at least one edit left, can\'t be in a design request, trade or transfer, and needs either no lineage or two parents on the site.');
            }
            $item = $this->items($user, self::REROLL_TAGS[$type])->firstWhere('id', (int) $itemId);
            if (!$item) {
                throw new \Exception('Please pick an item from your inventory.');
            }
            $name = $geno->fullName;
            $before = $this->describe($geno);
            $draw = $type == 'foal' ? $this->drawFoal($geno) : $this->drawImport();
            $anomalies = $this->drawAnomalies();
            $after = $this->describe($geno, ['anomaly' => $anomalies ? implode(', ', $anomalies) : null] + $draw);
            $edit = $this->save($geno, $item, $before, $after, $user, $type == 'foal' ? 'Foal Re-Roll' : 'Geno Re-Roll');

            if ($isLost = Genetics::isLethal(Genetics::parse($after['genotype']))) {
                Notifications::create('GENO_REROLL_FAILED', $user, ['geno_id' => e($name)]);
                (new MustangManager)->removeMustang($geno->fresh());
            }
            $this->isLost = $isLost;

            return $this->commitReturn($edit);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Whether a Geno's parents can have a foal with Lethal White Syndrome.
     *
     * @param Mustang $geno
     *
     * @return bool
     */
    public function canBeLethal($geno) {
        [$sire, $dam] = $this->parents($geno);
        if (!$sire) {
            return false;
        }
        [$sireGenes, $damGenes] = $this->parentGenes($geno, $sire, $dam);
        foreach (config('lorekeeper.genetics.lethal') as $locus => $allele) {
            if (in_array($allele, $sireGenes[$locus], true) && in_array($allele, $damGenes[$locus], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Gets a Geno's parents, if both are on the site with genotypes that can be read.
     *
     * @param Mustang $geno
     *
     * @return array the sire and dam, or nulls
     */
    public function parents($geno) {
        $lineage = $geno->lineage;
        if (!$lineage?->sire_id || !$lineage->dam_id) {
            return [null, null];
        }
        $parents = Mustang::withTrashed()->whereIn('id', [$lineage->sire_id, $lineage->dam_id])->with('image')->get()->keyBy('id');
        $sire = $parents->get($lineage->sire_id);
        $dam = $parents->get($lineage->dam_id);

        return $sire && $dam && count(array_filter($this->parentGenes($geno, $sire, $dam))) == 2 ? [$sire, $dam] : [null, null];
    }

    /**
     * Draws a new foal of a Geno's parents. It can have Lethal White Syndrome.
     *
     * @param Mustang $geno
     *
     * @return array
     */
    private function drawFoal($geno) {
        if (SalesMustang::where('mustang_id', $geno->id)->whereHas('sales')->exists()) {
            throw new \Exception('This Geno is listed in a sale post, so it can\'t be re-rolled.');
        }
        [$sire, $dam] = $this->parents($geno);
        [$sireGenes, $damGenes] = $this->parentGenes($geno, $sire, $dam);

        return (new BreedingManager)->offspring($sire, $dam, $sireGenes, $damGenes, true);
    }

    /**
     * Draws a Geno like a random import. It never has Lethal White Syndrome.
     *
     * @return array
     */
    private function drawImport() {
        $limits = ['anomalies' => 0] + ImportService::randomLimits();
        for ($try = 0; $try < 200; $try++) {
            $draw = (new GenoGenerator)->draw($limits);
            if (!Genetics::isLethal(Genetics::parse($draw['genotype']))) {
                return $draw;
            }
        }
        throw new \Exception('This Geno couldn\'t be re-rolled. Please let staff know.');
    }

    /**
     * Draws a re-rolled Geno's abnormalities, by the chances in REROLL_ANOMALIES.
     *
     * @return array
     */
    private function drawAnomalies() {
        $roll = random_int(1, 100);
        foreach (self::REROLL_ANOMALIES as $count => $chance) {
            $roll -= $chance;
            if ($roll <= 0) {
                break;
            }
        }
        $names = array_values(self::anomalies());
        $picked = [];
        while (count($picked) < $count) {
            $picked[] = array_splice($names, random_int(0, count($names) - 1), 1)[0];
        }

        return $picked;
    }

    /**
     * Replaces a Geno's traits with the ones that show in its genotype, and its abnormalities.
     *
     * @param Mustang $geno
     */
    private function replaceTraits($geno) {
        if (!$geno->image) {
            return;
        }
        $geno->image->features()->delete();
        $names = array_unique(array_merge(Genetics::read($geno->genotype)['traits'], $this->anomaliesOf($geno)));
        foreach (Feature::whereIn('name', $names)->orderBy('id')->get()->unique('name') as $feature) {
            MustangFeature::create(['mustang_image_id' => $geno->image->id, 'feature_id' => $feature->id, 'mustang_type' => 'Mustang']);
        }
    }

    /**
     * Lists the names of a Geno's traits.
     *
     * @param Mustang $geno
     *
     * @return array
     */
    private function traitsOf($geno) {
        return $geno->image ? MustangFeature::where('mustang_type', 'Mustang')->where('mustang_image_id', $geno->image->id)->orderBy('id')->get()->pluck('feature.name')->filter()->values()->all() : [];
    }

    /**
     * Spends the item, changes the Geno and its traits, and logs it. This counts as one of the Geno's edits.
     *
     * @param Mustang               $geno
     * @param \App\Models\Item\Item $item
     * @param array                 $before
     * @param array                 $after
     * @param User                  $user
     * @param string                $type   what the logs call it
     *
     * @return GenoEdit
     */
    private function save($geno, $item, $before, $after, $user, $type) {
        HorseManager::spendItem($user, $item->id, $type == 'Geno Studio' ? 'Used in Geno Studio' : 'Used to Re-Roll Geno', 'Used on '.$geno->fullName);

        $geno->update(array_intersect_key($after, array_flip(['genotype', 'phenotype', 'anomaly', 'sex', 'temperament'])));
        if ($after['subtype_id'] != $geno->image?->subtype_id) {
            $geno->image->update(['subtype_id' => $after['subtype_id']]);
        }

        $before['traits'] = $this->traitsOf($geno);
        $geno = $geno->fresh();
        $this->replaceTraits($geno);

        $edit = GenoEdit::create(['mustang_id' => $geno->id, 'user_id' => $user->id, 'item_id' => $item->id, 'item_name' => $item->name, 'old' => $before, 'new' => $this->describe($geno) + ['traits' => $this->traitsOf($geno)]]);
        if (!(new MustangManager)->createLog($user->id, null, null, null, $geno->id, $type, 'Used '.e($item->name).': '.e($before['genotype']).' to '.e($after['genotype']), 'mustang', true, $before, $edit->new)) {
            throw new \Exception('The change couldn\'t be logged.');
        }

        return $edit;
    }

    /**
     * Checks that a user can change a Geno.
     *
     * @param Mustang|null $geno
     * @param User         $user
     */
    private function checkGeno($geno, $user) {
        if (!$geno || !$geno->is_geno || $geno->user_id != $user->id) {
            throw new \Exception('You can only change your own Genos.');
        }
        if ($geno->genoEditsLeft < 1) {
            throw new \Exception('This Geno has no edits left. You can still finalize its design.');
        }
        if (!$geno->isAvailable) {
            throw new \Exception('This Geno is in a design request, trade or transfer. Finish or cancel that first.');
        }
        if (!Genetics::parse($geno->genotype)) {
            throw new \Exception('This Geno\'s genotype can\'t be read. Please ask staff to check it.');
        }
    }

    /**
     * Gets the Geno Studio tag of an item the user has.
     *
     * @param int  $itemId
     * @param User $user
     *
     * @return \App\Models\Item\ItemTag
     */
    private function tag($itemId, $user) {
        $item = $this->items($user)->firstWhere('id', (int) $itemId);
        if (!$item) {
            throw new \Exception('Please pick an item from your inventory.');
        }

        return $item->tags->where('is_active', 1)->firstWhere('tag', 'geno-studio');
    }

    /**
     * Works out what an item does to a Geno. Throws the item's own message if it refuses.
     *
     * @param Mustang                  $geno
     * @param \App\Models\Item\ItemTag $tag
     * @param bool                     $isFinal whether to make the draws that are left to chance
     *
     * @return array after (null while it's left to chance) and notes
     */
    private function result($geno, $tag, $isFinal = false) {
        $data = $tag->getData();
        $genes = Genetics::parse($geno->genotype);
        $anomalies = $this->anomaliesOf($geno);
        [$sire, $dam] = $this->parents($geno);
        foreach ($data['rules'] as $rule) {
            if ($this->matches($rule, $genes, $anomalies, $sire && $dam)) {
                throw new \Exception($rule['message']);
            }
        }
        if (!$data['steps']) {
            throw new \Exception('This item hasn\'t been set up yet. Please let staff know.');
        }
        if ($data['steps'][0]['effect'] == 'reroll') {
            return $this->reroll($geno, $genes, $anomalies, $sire, $dam, $isFinal);
        }

        $oldGenes = $genes;
        $old = [Genetics::write($genes), $anomalies];
        $notes = [];
        $isRandom = false;
        foreach ($data['steps'] as $step) {
            if ($step['effect'] == 'add_anomaly') {
                $choices = array_values(array_diff($step['target'] == '*' ? self::anomalies() : [$step['target']], $anomalies));
                if ($choices) {
                    if (count($choices) > 1 && !$isFinal) {
                        $isRandom = true;
                        $notes[] = 'Adds a random abnormality. You\'ll see which one after you confirm.';
                        continue;
                    }
                    $anomalies[] = $choices[random_int(0, count($choices) - 1)];
                }
            } elseif ($step['effect'] == 'remove_anomaly') {
                $anomalies = $step['target'] == '*' ? [] : array_values(array_diff($anomalies, [$step['target']]));
            } else {
                $genes = $this->change($genes, $step);
            }
        }
        if (!$isRandom && $old == [Genetics::write($genes), $anomalies]) {
            throw new \Exception($data['message'] ?: $tag->item->name.' wouldn\'t change anything on this Geno.');
        }
        // Only the genes that changed, so one that was already unusual doesn't get in the way of other items
        $changed = array_filter($genes, fn ($pair, $locus) => $pair !== $oldGenes[$locus], ARRAY_FILTER_USE_BOTH);
        if ($sire && $dam) {
            [$sireGenes, $damGenes] = $this->parentGenes($geno, $sire, $dam);
            if (!Genetics::isPossible($sireGenes, $damGenes, $changed)) {
                throw new \Exception('That item cannot be used because the result is not genetically possible from the parents.');
            }
        }

        return ['after' => $this->describe($geno, [
            'genotype' => Genetics::write($genes),
            'anomaly'  => $anomalies ? implode(', ', $anomalies) : null,
        ]), 'notes' => $notes, 'isRandom' => false];
    }

    /**
     * Makes one change to a Geno's genes. If it can't be made, nothing changes.
     *
     * @param array $genes
     * @param array $step
     *
     * @return array
     */
    private function change($genes, $step) {
        [$locus, $allele] = explode(':', $step['target']);
        $pair = $genes[$locus];
        $copies = count(array_keys($pair, $allele, true));
        // What's there without the allele. The base genes always have two alleles, so it's the other one
        $empty = $locus == 'extension' || $locus == 'agouti' ? current(array_diff(config('lorekeeper.genetics.loci')[$locus], [$allele])) : 'n';

        switch ($step['effect']) {
            case 'two':
                $pair = $copies ? [$allele, $allele] : $pair;
                break;
            case 'add':
                $space = array_search($empty, $pair, true);
                if ($space !== false) {
                    $pair[$space] = $allele;
                }
                break;
            case 'one':
                $pair = $copies == 2 ? [$empty, $allele] : $pair;
                break;
            case 'remove':
                $pair = array_map(fn ($copy) => $copy === $allele ? $empty : $copy, $pair);
                break;
            case 'swap':
                $to = explode(':', $step['to'])[1];
                $pair = array_map(fn ($copy) => $copy === $allele ? $to : $copy, $pair);
                break;
        }
        $genes[$locus] = Genetics::sortPair($locus, $pair);

        return $genes;
    }

    /**
     * Re-rolls a Geno. With parents, it's a new foal of theirs. Without, it's a random Geno with a coat of the same
     * rarity, and as many markings and modifiers, and mutations. Either way, each abnormality has a 50% chance of being lost.
     *
     * The draw isn't shown before it's confirmed, or players could look again until they liked it.
     *
     * @param Mustang      $geno
     * @param array        $genes
     * @param array        $anomalies
     * @param Mustang|null $sire
     * @param Mustang|null $dam
     * @param bool         $isFinal
     *
     * @return array
     */
    private function reroll($geno, $genes, $anomalies, $sire, $dam, $isFinal) {
        $generator = new GenoGenerator;
        $hasParents = $sire && $dam;
        $counts = $hasParents ? null : $generator->measure(Genetics::write($genes));

        if (!$isFinal) {
            $notes = $hasParents
                ? ['A new foal of '.$sire->fullName.' and '.$dam->fullName.', with its own genes, sex, build and temperament.']
                : ['A new '.($generator->rarityName($counts['rarity']) ?? 'random').' coat, with '.$counts['markings'].' '.($counts['markings'] == 1 ? 'marking or modifier' : 'markings and modifiers').' and '.$counts['mutations'].' '.($counts['mutations'] == 1 ? 'mutation' : 'mutations').', as it has now.'];
            if ($anomalies) {
                $notes[] = (count($anomalies) == 1 ? 'Its abnormality has' : 'Each abnormality has').' a 50% chance of being lost.';
            }
            $notes[] = 'You\'ll see the result after you confirm, and it can\'t be undone.';

            return ['after' => null, 'notes' => $notes, 'isRandom' => true];
        }

        $kept = array_values(array_filter($anomalies, fn () => random_int(0, 1) == 1));
        if ($hasParents) {
            $foal = (new BreedingManager)->offspring($sire, $dam, ...$this->parentGenes($geno, $sire, $dam));
        } else {
            $foal = ['genotype' => $generator->drawExact($counts)];
            // A re-rolled abnormality can be any of them
            $names = array_values(self::anomalies());
            shuffle($names);
            $kept = array_slice($names, 0, count($kept));
        }

        return ['after' => $this->describe($geno, ['anomaly' => $kept ? implode(', ', $kept) : null] + $foal), 'notes' => [], 'isRandom' => true];
    }

    /**
     * Whether a Geno meets a reason to be refused.
     *
     * @param array $rule
     * @param array $genes
     * @param array $anomalies
     * @param bool  $hasParents
     *
     * @return bool
     */
    private function matches($rule, $genes, $anomalies, $hasParents) {
        $copies = 0;
        if (self::CONDITIONS[$rule['condition']]['target'] == 'gene') {
            [$locus, $allele] = explode(':', $rule['target']);
            $copies = count(array_keys($genes[$locus], $allele, true));
        }
        $hasAnomaly = ($rule['target'] ?? null) == '*' ? (bool) $anomalies : in_array($rule['target'], $anomalies, true);

        return [
            'two'        => $copies == 2,
            'one'        => $copies == 1,
            'any'        => $copies > 0,
            'none'       => $copies == 0,
            'anomaly'    => $hasAnomaly,
            'no_anomaly' => !$hasAnomaly,
            'parents'    => $hasParents,
            'no_parents' => !$hasParents,
        ][$rule['condition']];
    }

    /**
     * Gets the genes a Geno's parents had when it was born. Uses what they have now if that wasn't saved, or can't be read anymore.
     *
     * @param Mustang $geno
     * @param Mustang $sire
     * @param Mustang $dam
     *
     * @return array the sire's and dam's, each null if it can't be read
     */
    private function parentGenes($geno, $sire, $dam) {
        $saved = $geno->parent_genotypes;

        return [
            Genetics::parse($saved['sire'] ?? null) ?? Genetics::parse($sire->genotype),
            Genetics::parse($saved['dam'] ?? null) ?? Genetics::parse($dam->genotype),
        ];
    }

    /**
     * Lists a Geno's abnormalities.
     *
     * @param Mustang $geno
     *
     * @return array
     */
    private function anomaliesOf($geno) {
        return array_values(array_filter(array_map('trim', explode(',', (string) $geno->anomaly))));
    }

    /**
     * Describes a Geno, with any changes.
     *
     * @param Mustang $geno
     * @param array   $changes
     *
     * @return array
     */
    private function describe($geno, $changes = []) {
        $details = array_intersect_key($changes, array_flip(['genotype', 'anomaly', 'sex', 'temperament', 'subtype_id'])) + [
            'genotype'    => $geno->genotype,
            'anomaly'     => $geno->anomaly,
            'sex'         => $geno->sex,
            'temperament' => $geno->temperament,
            'subtype_id'  => $geno->image?->subtype_id,
        ];

        return $details + [
            'phenotype' => isset($changes['genotype']) ? Genetics::read($changes['genotype'])['phenotype'] : $geno->phenotype,
            'build'     => Subtype::where('id', $details['subtype_id'])->value('name'),
        ];
    }

    /**
     * Sums up a Geno and an item's settings, to tell whether either changed after a preview.
     *
     * @param Mustang                  $geno
     * @param \App\Models\Item\ItemTag $tag
     *
     * @return string
     */
    private function token($geno, $tag) {
        return hash('sha256', json_encode([$geno->id, $geno->genotype, $geno->anomaly, $geno->genoEditsUsed, $tag->item_id, $tag->getData()]));
    }
    /*
    |--------------------------------------------------------------------------
    | Geno Studio Manager
    |--------------------------------------------------------------------------
    |
    | Lets players change their Genos with items, without staff approval. What
    | an item does is set on its Geno Studio tag. Each change uses up the item
    | and one of the Geno's edits.
    |
    */

    /**
     * The item tag each kind of re-roll uses.
     */
    public const REROLL_TAGS = ['import' => 'reroll_import_geno', 'foal' => 'reroll_lineaged_geno'];

    /**
     * How many abnormalities a re-roll gives => the chance, out of 100. The old ones are always lost.
     */
    public const REROLL_ANOMALIES = [0 => 90, 1 => 5, 2 => 5];

    /**
     * What an item can do, and the kind of target each one needs.
     */
    public const EFFECTS = [
        'two'            => ['name' => 'Give two copies, if it has one', 'target' => 'gene'],
        'add'            => ['name' => 'Add one copy', 'target' => 'gene'],
        'one'            => ['name' => 'Reduce to one copy', 'target' => 'gene'],
        'remove'         => ['name' => 'Remove every copy', 'target' => 'gene'],
        'swap'           => ['name' => 'Turn into another allele', 'target' => 'gene'],
        'add_anomaly'    => ['name' => 'Add an abnormality', 'target' => 'anomaly'],
        'remove_anomaly' => ['name' => 'Remove an abnormality', 'target' => 'anomaly'],
        'reroll'         => ['name' => 'Re-roll the whole Geno', 'target' => null],
    ];

    /**
     * Reasons an item can refuse a Geno, and the kind of target each one needs.
     */
    public const CONDITIONS = [
        'two'         => ['name' => 'Has two copies of', 'target' => 'gene'],
        'one'         => ['name' => 'Has exactly one copy of', 'target' => 'gene'],
        'any'         => ['name' => 'Has any copy of', 'target' => 'gene'],
        'none'        => ['name' => 'Doesn\'t have', 'target' => 'gene'],
        'anomaly'     => ['name' => 'Has the abnormality', 'target' => 'anomaly'],
        'no_anomaly'  => ['name' => 'Doesn\'t have the abnormality', 'target' => 'anomaly'],
        'parents'     => ['name' => 'Has parents', 'target' => null],
        'no_parents'  => ['name' => 'Has no parents', 'target' => null],
    ];
}
