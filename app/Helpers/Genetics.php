<?php

namespace App\Helpers;

class Genetics {
    /*
    |--------------------------------------------------------------------------
    | Genetics
    |--------------------------------------------------------------------------
    |
    | Reads genotypes written like "Ee Aa nCr nT" and works out the phenotype,
    | using the genes and coat names in config/lorekeeper/genetics.php.
    |
    */

    /**
     * Reads a genotype.
     *
     * @param string|null $text genes separated by spaces, commas or slashes
     *
     * @return array genotype (tidied up), phenotype and errors; the first two are null if there are errors
     */
    public static function read($text) {
        $pairs = self::pairs();
        $genes = [];
        $errors = [];

        foreach (preg_split('/[\s,\/]+/', (string) $text, -1, PREG_SPLIT_NO_EMPTY) as $gene) {
            if (preg_match('/^(n?Mu_?|Mun|MuMu)$/', $gene)) {
                $errors[] = '"'.$gene.'" is the old way to write Mushroom. Use msfmsf if it shows, or nmsf if it\'s only carried.';
                continue;
            }
            if (preg_match('/^(nRn|Rnn|RnRn|Rn_)$/', $gene)) {
                $errors[] = '"'.$gene.'" is the old way to write Roan. Use nR or RR.';
                continue;
            }
            if (preg_match('/^(Mr(Str|trt)|(Str|trt)Mr)$/', $gene)) {
                $errors[] = '"'.$gene.'" is the old way to write Merle. It shares a locus with Roan now, such as nMr or MrR, and Striped and Tortoiseshell are written separately.';
                continue;
            }
            if (!isset($pairs[$gene])) {
                $errors[] = '"'.$gene.'" is not a gene in this breed. Capital letters matter, and each gene needs both copies, such as nCr or CrCr.';
                continue;
            }

            [$locus, $alleles] = $pairs[$gene];
            if (isset($genes[$locus])) {
                $errors[] = '"'.implode('', $genes[$locus]).'" and "'.$gene.'" can\'t be on the same horse, because they share a locus.';
                continue;
            }
            $genes[$locus] = $alleles;
        }

        if (!$errors && !isset($genes['extension'], $genes['agouti'])) {
            $errors[] = 'A genotype needs both base genes, such as Ee Aa.';
        }
        if ($errors) {
            return ['genotype' => null, 'phenotype' => null, 'errors' => $errors];
        }

        $genotype = [];
        foreach (array_keys(config('lorekeeper.genetics.loci')) as $locus) {
            if (isset($genes[$locus])) {
                $genotype[] = implode('', $genes[$locus]);
            }
        }

        return ['genotype' => implode(' ', $genotype), 'phenotype' => self::phenotype($genes), 'errors' => []];
    }

    /**
     * Makes a random genotype from the breed's genes, in locus order.
     * Each one is checked like a typed genotype, and drawn again if it can't be read or has no phenotype.
     *
     * @param int $tries how many times to draw before giving up
     *
     * @return array|null genotype and phenotype, or null if no draw worked
     */
    public static function random($tries = 50) {
        for ($try = 0; $try < $tries; $try++) {
            $genes = [];
            foreach (config('lorekeeper.genetics.loci') as $locus => $alleles) {
                $isBase = in_array($locus, ['extension', 'agouti']);
                // The base genes are always there; every other gene about 1 time in 4
                if (!$isBase && random_int(1, 4) > 1) {
                    continue;
                }
                // Every pair the locus allows: two of its alleles, or (other than the base genes) one copy with "n"
                $choices = [];
                foreach ($alleles as $i => $first) {
                    foreach (array_slice($alleles, $i) as $second) {
                        $choices[] = [$first, $second];
                    }
                    if (!$isBase) {
                        $choices[] = ['n', $first];
                    }
                }
                $genes[$locus] = $choices[array_rand($choices)];
            }

            $result = self::read(self::write($genes));
            if (!$result['errors'] && trim((string) $result['phenotype']) !== '') {
                return ['genotype' => $result['genotype'], 'phenotype' => $result['phenotype']];
            }
        }

        return null;
    }

    /**
     * Reads a genotype into allele pairs, for breeding.
     *
     * @param string|null $text
     *
     * @return array|null every locus with its pair of alleles ("n" where there's no copy), or null if it can't be read
     */
    public static function parse($text) {
        $result = self::read($text);
        if ($result['errors']) {
            return null;
        }

        $pairs = self::pairs();
        $genes = array_map(fn () => ['n', 'n'], config('lorekeeper.genetics.loci'));
        foreach (explode(' ', $result['genotype']) as $gene) {
            [$locus, $alleles] = $pairs[$gene];
            $genes[$locus] = $alleles;
        }

        return $genes;
    }

    /**
     * Checks for Lethal White Syndrome: two copies of Overo, or of Dominant White.
     *
     * @param array $genes from parse(), or only some of its loci
     *
     * @return bool
     */
    public static function isLethal($genes) {
        foreach (config('lorekeeper.genetics.lethal') as $locus => $allele) {
            if (($genes[$locus] ?? null) === [$allele, $allele]) {
                return true;
            }
        }

        return false;
    }

    /**
     * Checks whether two parents could have a foal with these genes: at each locus, one allele from the sire and one from the dam.
     * A foal with Lethal White Syndrome is never born, so that isn't possible either.
     *
     * @param array $sireGenes from parse()
     * @param array $damGenes
     * @param array $genes     the foal's, by locus. Only the loci given are checked
     *
     * @return bool
     */
    public static function isPossible($sireGenes, $damGenes, $genes) {
        if (self::isLethal($genes)) {
            return false;
        }
        foreach ($genes as $locus => [$first, $second]) {
            $sire = $sireGenes[$locus];
            $dam = $damGenes[$locus];
            if (!(in_array($first, $sire, true) && in_array($second, $dam, true)) && !(in_array($second, $sire, true) && in_array($first, $dam, true))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Writes allele pairs back as a genotype, in the usual order and spelling.
     *
     * @param array $genes pairs of alleles, by locus
     *
     * @return string
     */
    public static function write($genes) {
        $written = [];
        foreach (config('lorekeeper.genetics.loci') as $locus => $alleles) {
            $pair = $genes[$locus] ?? ['n', 'n'];
            if ($pair === ['n', 'n']) {
                continue;
            }
            $written[] = implode('', self::sortPair($locus, $pair));
        }

        return implode(' ', $written);
    }

    /**
     * Puts a pair of alleles in the usual order: the order the locus lists them in, with "n" first.
     *
     * @param string $locus
     * @param array  $pair
     *
     * @return array
     */
    public static function sortPair($locus, $pair) {
        $order = array_flip(config('lorekeeper.genetics.loci.'.$locus));
        usort($pair, fn ($a, $b) => ($a === 'n' ? -1 : $order[$a]) <=> ($b === 'n' ? -1 : $order[$b]));

        return $pair;
    }

    /**
     * Tidies up the genotype in form data, and fills in the phenotype if it was left empty.
     * A genotype that can't be read is left as it is, so staff can still record something unusual.
     *
     * @param array $data
     *
     * @return array
     */
    public static function fill($data) {
        if (empty($data['genotype'])) {
            return $data;
        }

        $result = self::read($data['genotype']);
        if (!$result['errors']) {
            $data['genotype'] = $result['genotype'];
            if (empty($data['phenotype'])) {
                $data['phenotype'] = $result['phenotype'];
            }
        }

        return $data;
    }

    /**
     * Lists the coat color chart: each dilute with its chestnut, bay and black coats and the genes that make them.
     *
     * @return array rows by dilute name, each a list of [coat name, genes]
     */
    public static function chart() {
        $order = array_flip(array_keys(config('lorekeeper.genetics.dilutes')));
        $rows = [];
        foreach (config('lorekeeper.genetics.chart') as $label => $genes) {
            // "Sc_ Och_" on the chart is "Och Sc" in the list of coat names
            $dilutes = array_map(fn ($gene) => ['prlprl' => 'prl', 'msfmsf' => 'msf'][$gene] ?? rtrim($gene, '_'), explode(' ', $genes));
            usort($dilutes, fn ($a, $b) => $order[$a] <=> $order[$b]);
            $names = config('lorekeeper.genetics.coats')[implode(' ', $dilutes)];
            foreach (['ee_', 'E_ A_', 'E_ aa'] as $base => $baseGenes) {
                $rows[$label][] = [$names[$base], $baseGenes.' '.$genes];
            }
        }

        return $rows;
    }

    /**
     * Gets the name of the trait for a row on the coat color chart.
     * The chart says "Champagne (Ch)", but the trait is just "Champagne".
     *
     * @param string $label
     *
     * @return string
     */
    public static function traitName($label) {
        return preg_replace('/ \(.*\)$/', '', $label);
    }

    /**
     * Describes how a set of genes looks.
     *
     * @param array $genes pairs of alleles, by locus
     *
     * @return string
     */
    private static function phenotype($genes) {
        $count = fn ($locus, $allele) => count(array_keys($genes[$locus] ?? [], $allele, true));
        $shown = [];
        $carried = [];

        // Coat
        $dilutes = [];
        $cream = $count('cream', 'Cr');
        $pearl = $count('cream', 'prl');
        if ($cream == 2) {
            $dilutes[] = 'CrCr';
        } elseif ($cream && $pearl) {
            $dilutes[] = 'Crprl';
        } elseif ($cream) {
            $dilutes[] = 'Cr';
        } elseif ($pearl == 2) {
            $dilutes[] = 'prl';
        } elseif ($pearl) {
            $carried[] = 'Pearl';
        }
        foreach (['champagne' => 'Ch', 'ochre' => 'Och', 'cherry' => 'Sc', 'smoke' => 'S'] as $locus => $allele) {
            if ($count($locus, $allele)) {
                $dilutes[] = $allele;
            }
        }
        // Mushroom only shows with two copies
        if ($mushroom = $count('mushroom', 'msf')) {
            if ($mushroom == 2) {
                $dilutes[] = 'msf';
            } else {
                $carried[] = 'Mushroom';
            }
        }
        $base = $count('extension', 'e') == 2 ? 0 : ($count('agouti', 'A') ? 1 : 2);
        $shown[] = self::coat($dilutes, $base);

        // Modifiers
        $isTinted = $count('tinted', 't') == 2;
        $silver = $count('silver', 'Z');
        $flaxen = $count('flaxen', 'f');
        // Silver only shows on a bay or black base
        $showsSilver = $silver && $base != 0;
        // Flaxen only shows with two copies, on a chestnut base
        $showsFlaxen = $flaxen == 2 && $base == 0;
        if ($count('grey', 'G')) {
            $shown[] = 'Grey';
        }
        if ($showsSilver) {
            $shown[] = ($isTinted ? 'Tinted ' : '').'Silver';
        } elseif ($silver) {
            $carried[] = 'Silver';
        }
        if ($showsFlaxen) {
            $shown[] = ($isTinted ? 'Tinted ' : '').'Flaxen';
        } elseif ($flaxen) {
            $carried[] = ($count('tinted', 't') && !$showsSilver ? 'Tinted ' : '').'Flaxen';
        }
        // Tinted only shows with two copies, on top of Silver or Flaxen that shows
        if ($count('tinted', 't') && !($isTinted && ($showsSilver || $showsFlaxen)) && !($flaxen && !$showsFlaxen && !$showsSilver)) {
            $carried[] = 'Tinted';
        }
        // Primal only shows with Dun, on the other copy of the same gene
        $primal = $count('dun', 'Pr');
        $showsPrimal = $primal && $count('dun', 'D');
        if ($primal && !$showsPrimal) {
            $carried[] = 'Primal';
        }
        foreach (['sooty' => ['Sty', 'Sooty'], 'pangare' => ['P', 'Pangare'], 'dun' => ['D', $showsPrimal ? 'Primal Dun' : 'Dun']] as $locus => [$allele, $name]) {
            if ($count($locus, $allele)) {
                $shown[] = $name;
            }
        }

        // Roan, and the patterns that only show with it. Striped needs Merle too, and Tortoiseshell needs two copies
        $roan = $count('roan', 'R');
        $merle = $count('roan', 'Mr');
        $striped = $count('distribution', 'Str');
        $tortoiseshell = $count('distribution', 'trt');
        $showsStriped = $roan && $merle && $striped;
        $showsTortoiseshell = $roan && $tortoiseshell == 2;
        if ($showsStriped && !$tortoiseshell) {
            // Goes before the coat, e.g. "Striped Chestnut Roan"
            array_unshift($shown, 'Striped');
        } elseif ($showsStriped) {
            $shown[] = 'Tabby';
        } elseif ($showsTortoiseshell) {
            $shown[] = 'Tortoiseshell';
        } elseif ($roan && $merle) {
            $shown[] = 'Merle';
        }
        if ($roan) {
            $shown[] = 'Roan';
        }

        // White markings
        foreach (['tobiano' => ['T', 'Tobiano'], 'sabino' => ['Sb', 'Sabino'], 'overo' => ['O', 'Overo'], 'white' => ['W', 'Dominant White']] as $locus => [$allele, $name]) {
            if ($count($locus, $allele)) {
                $shown[] = $name;
            }
        }
        $lp = $count('leopard', 'Lp');
        $patterns = [1 => $count('pattern', 'PATN1'), 2 => $count('pattern', 'PATN2')];
        if ($lp) {
            $used = null;
            if ($lp == 2 && $patterns[1] == 2) {
                [$name, $used] = ['Fewspot', 1];
            } elseif ($lp == 2 && $patterns[2] == 2) {
                [$name, $used] = ['Snowcap', 2];
            } elseif ($lp == 2) {
                $name = 'Varnish Roan';
            } elseif ($patterns[1]) {
                [$name, $used] = ['Leopard', 1];
            } elseif ($patterns[2]) {
                [$name, $used] = ['Blanket', 2];
            } else {
                $name = 'Snowflake';
            }
            $shown[] = $name;
        }
        foreach ($patterns as $number => $copies) {
            if ($copies && (!$lp || $used != $number)) {
                $carried[] = 'PATN'.$number;
            }
        }

        // Mutations
        // Rosal only shows with two copies
        if ($rosal = $count('rosal', 'rl')) {
            if ($rosal == 2) {
                $shown[] = 'Rosal';
            } else {
                $carried[] = 'Rosal';
            }
        }
        $hasWhite = $count('tobiano', 'T') || $count('sabino', 'Sb') || $count('overo', 'O') || $count('white', 'W') || $count('osprey', 'Osp') || $count('monarch', 'Kb');
        if ($count('holstein', 'Hn')) {
            if ($count('tobiano', 'T') || $count('overo', 'O')) {
                $shown[] = 'Holstein';
            } else {
                $carried[] = 'Holstein';
            }
        }
        foreach (['shepard' => ['Sh', 'Shepard'], 'osprey' => ['Osp', 'Osprey'], 'peony' => ['Py', 'Peony'], 'monarch' => ['Kb', 'Monarch']] as $locus => [$allele, $name]) {
            if ($count($locus, $allele)) {
                $shown[] = $name;
            }
        }
        if ($count('carto', 'Ct')) {
            if ($hasWhite || $roan) {
                $shown[] = 'Carto';
            } else {
                $carried[] = 'Carto';
            }
        }
        if ($striped && !$showsStriped) {
            $carried[] = 'Striped';
        }
        if ($tortoiseshell && !$showsTortoiseshell && !$showsStriped) {
            $carried[] = 'Tortoiseshell';
        }
        // Merle is only listed when there's no pattern gene to list instead
        if ($merle && !$roan && !$striped && !$tortoiseshell) {
            $carried[] = 'Merle';
        }

        // Words are separated by spaces only, e.g. "Chestnut Tobiano Holstein"
        return implode(' ', $shown).($carried ? ' (carries '.implode(' ', $carried).')' : '');
    }

    /**
     * Names a coat. Combinations the chart doesn't cover use the closest name it does have, plus the other dilutes.
     *
     * @param array $dilutes in the order used by the chart
     * @param int   $base    0 for chestnut, 1 for bay, 2 for black
     *
     * @return string
     */
    private static function coat($dilutes, $base) {
        $coats = config('lorekeeper.genetics.coats');
        $key = implode(' ', $dilutes);
        if (isset($coats[$key])) {
            return $coats[$key][$base];
        }

        // Three or more dilutes: name the first charted pair, then list the rest
        foreach ($dilutes as $i => $first) {
            foreach (array_slice($dilutes, $i + 1) as $second) {
                if (isset($coats[$first.' '.$second])) {
                    $rest = array_map(fn ($dilute) => config('lorekeeper.genetics.dilutes.'.$dilute), array_diff($dilutes, [$first, $second]));

                    return $coats[$first.' '.$second][$base].' with '.implode(' and ', $rest);
                }
            }
        }

        return $coats[''][$base];
    }

    /**
     * Lists every way a pair of alleles can be written, with its locus and the tidy order.
     *
     * @return array
     */
    private static function pairs() {
        $pairs = [];
        foreach (config('lorekeeper.genetics.loci') as $locus => $alleles) {
            $isBase = in_array($locus, ['extension', 'agouti']);
            foreach ($alleles as $i => $first) {
                foreach (array_slice($alleles, $i) as $second) {
                    $pairs[$first.$second] = $pairs[$second.$first] = [$locus, [$first, $second]];
                }
                if (!$isBase) {
                    $pairs['n'.$first] = $pairs[$first.'n'] = [$locus, ['n', $first]];
                }
            }
        }
        // The pattern genes are often written without the n
        $pairs['PATN1'] = $pairs['nPATN1'];
        $pairs['PATN2'] = $pairs['nPATN2'];

        return $pairs;
    }
}
