<?php

use App\Helpers\Genetics;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up() {
        $changes = [];
        $add = function ($table, $row, $new) use (&$changes) {
            $new = array_filter($new, fn ($value, $column) => $value !== $row->$column, ARRAY_FILTER_USE_BOTH);
            if ($new) {
                $changes[] = ['table' => $table, 'id' => $row->id, 'old' => array_intersect_key((array) $row, $new), 'new' => $new];
            }
        };

        foreach (['mustangs' => 'Horse', 'sightings' => 'Sighting'] as $table => $type) {
            foreach (DB::table($table)->whereNotNull('genotype')->orderBy('id')->get(['id', 'name', 'genotype', 'phenotype']) as $row) {
                if (!$converted = $this->convert($row->genotype)) {
                    continue;
                }
                $label = $type.' '.$row->id.($row->name ? ' ('.$row->name.')' : '');
                $isAutomatic = $converted['old'] !== null && trim((string) $row->phenotype) === $converted['old'];
                $add($table, $row, ['genotype' => $converted['genotype']] + ($isAutomatic ? ['phenotype' => $converted['new']] : []));

                if ($converted['isCrowded']) {
                    $this->say($label.' had more Merle and Roan than fits on one gene, so it\'s MrR now.');
                }
                if ($converted['new'] === null) {
                    $this->say($label.': its genotype can\'t be read. Please check it: '.$converted['genotype']);
                } elseif (!$isAutomatic && trim((string) $row->phenotype) !== '') {
                    $this->say($label.': its phenotype was written by hand, so it was left alone. Please check it: '.$row->phenotype);
                } elseif ($isAutomatic && $converted['new'] !== $converted['old']) {
                    $this->say($label.' was "'.$converted['old'].'" and is now "'.$converted['new'].'".');
                }
            }
        }

        // Geno Studio items name the gene they change
        foreach (DB::table('item_tags')->where('tag', 'geno-studio')->whereNotNull('data')->get(['id', 'item_id', 'data']) as $row) {
            $data = str_replace(['"roan:Rn"', '"distribution:Mr"'], ['"roan:R"', '"roan:Mr"'], $row->data);
            $add('item_tags', $row, ['data' => $data]);
            foreach (json_decode($data, true)['steps'] ?? [] as $step) {
                if (isset($step['to']) && strtok($step['to'], ':') != strtok($step['target'], ':')) {
                    $this->say('The Geno Studio item "'.DB::table('items')->where('id', $row->item_id)->value('name').'" swaps Merle with Striped or Tortoiseshell, which are different genes now. Please edit it.');
                }
            }
        }

        // Only the sentences the traits came with, never text that staff have written
        foreach (DB::table('features')->whereIn('name', array_keys(self::TEXT))->get(['id', 'name', 'description', 'parsed_description']) as $row) {
            [$from, $to] = self::TEXT[$row->name];
            $add('features', $row, [
                'description'        => $row->description === null ? null : str_replace($from, $to, $row->description),
                'parsed_description' => $row->parsed_description === null ? null : str_replace($from, $to, $row->parsed_description),
            ]);
        }

        // The old values are kept first, so this can be undone
        File::put($this->file(), json_encode($changes, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
        DB::transaction(function () use ($changes) {
            foreach ($changes as $change) {
                DB::table($change['table'])->where('id', $change['id'])->update($change['new']);
            }
        });
    }

    /**
     * Reverse the migrations. Anything edited since then is left alone.
     */
    public function down() {
        if (!File::exists($this->file())) {
            return;
        }
        foreach (json_decode(File::get($this->file()), true, 512, JSON_THROW_ON_ERROR) as $change) {
            $row = (array) DB::table($change['table'])->where('id', $change['id'])->first();
            if ($row && array_intersect_key($row, $change['new']) == $change['new']) {
                DB::table($change['table'])->where('id', $change['id'])->update($change['old']);
            } else {
                $this->say('Skipped '.$change['table'].' '.$change['id'].', because it was changed or deleted since.');
            }
        }
    }

    /**
     * Moves Merle to Roan's gene, and writes Roan as R.
     *
     * @param string $genotype
     *
     * @return array|null genotype, with the old and new phenotype (null if it can't be read), or null if there's nothing to change
     */
    private function convert($genotype) {
        $count = ['Rn' => 0, 'Mr' => 0, 'Str' => 0, 'trt' => 0];
        $rest = [];
        foreach (preg_split('/[\s,\/]+/', $genotype, -1, PREG_SPLIT_NO_EMPTY) as $gene) {
            if (preg_match('/^(n|Rn|Mr|Str|trt)(n|Rn|Mr|Str|trt)$/', $gene, $match) && $gene != 'nn') {
                foreach (array_diff(array_slice($match, 1), ['n']) as $allele) {
                    $count[$allele]++;
                }
            } else {
                $rest[] = $gene;
            }
        }
        if (!array_sum($count)) {
            return null;
        }

        $pair = fn ($alleles) => $alleles ? implode('', array_pad($alleles, -2, 'n')) : null;
        $isCrowded = $count['Mr'] + $count['Rn'] > 2;
        $roan = $isCrowded ? 'MrR' : $pair(array_merge(array_fill(0, $count['Mr'], 'Mr'), array_fill(0, $count['Rn'], 'R')));
        $distribution = $pair(array_merge(array_fill(0, $count['Str'], 'Str'), array_fill(0, $count['trt'], 'trt')));

        // Mushroom may still be written the old way until update-mushroom-gene is run, so it's only read the new way
        $mushroom = current(preg_grep('/^(nMu|Mun|MuMu)$/', $rest)) ?: null;
        $readable = $mushroom ? array_replace($rest, array_fill_keys(array_keys($rest, $mushroom), 'msfmsf')) : $rest;
        $new = Genetics::read(implode(' ', array_filter(array_merge($readable, [$roan, $distribution]))));
        if ($new['errors']) {
            return ['genotype' => implode(' ', array_filter(array_merge($rest, [$roan, $distribution]))), 'old' => null, 'new' => null, 'isCrowded' => $isCrowded];
        }

        // How the site described it before: Merle, Striped and Tortoiseshell came last, and didn't need Roan
        $old = Genetics::read(implode(' ', array_merge($readable, $count['Rn'] ? ['nR'] : [])))['phenotype'];
        $shown = array_filter([
            $count['Mr'] ? ($count['trt'] ? 'Tortoiseshell Merle' : 'Merle') : null,
            $count['Str'] ? 'Striped' : null,
            $count['trt'] == 2 ? 'Tortoiseshell' : null,
        ]);
        [$look, $carried] = array_pad(explode(' (carries ', rtrim($old, ')'), 2), 2, null);
        $carried = array_filter([$carried, $count['trt'] == 1 && !$count['Mr'] ? 'Tortoiseshell' : null]);
        $old = implode(' ', array_merge([$look], $shown)).($carried ? ' (carries '.implode(' ', $carried).')' : '');

        return [
            'genotype'  => $mushroom ? str_replace('msfmsf', $mushroom, $new['genotype']) : $new['genotype'],
            'old'       => $old,
            'new'       => $new['phenotype'],
            'isCrowded' => $isCrowded,
        ];
    }

    /**
     * Tells whoever is running this about something they may want to check.
     *
     * @param string $text
     */
    private function say($text) {
        if (!app()->runningUnitTests()) {
            echo "\n  ".$text;
        }
    }

    /**
     * Where the old values are kept. It isn't sent to GitHub.
     *
     * @return string
     */
    private function file() {
        return storage_path('app/merle-roan-backup.json');
    }

    /**
     * Trait => [old sentence, new sentence].
     */
    private const TEXT = [
        'Tortoiseshell' => [
            '<p>Interactions: Merle (Mrtrt, causes all coat color distributions to follow the pattern of merle.)</p>',
            '<p>Only shows with Roan (R_), otherwise carried.</p><p>Interactions: Merle and Roan (MrR, causes all coat color distributions to follow the pattern of merle.)</p><p>Shares a locus with (Str).</p>',
        ],
        'Striped' => [
            '<p>Shares a locus with (trt) and (Mr).</p>',
            '<p>Only shows with Merle and Roan (MrR), otherwise carried. Together with Tortoiseshell (Strtrt), it shows as Tabby.</p><p>Shares a locus with (trt).</p>',
        ],
        'Merle' => [
            '<p>Dominant expression (MrMr) affects the head, mane, tail, and legs.</p>',
            '<p>Only shows with Roan (MrR), otherwise carried.</p><p>Shares a locus with (R).</p>',
        ],
    ];
};
