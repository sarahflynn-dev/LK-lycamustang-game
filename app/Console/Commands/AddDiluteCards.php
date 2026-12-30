<?php

namespace App\Console\Commands;

use App\Helpers\Genetics;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AddDiluteCards extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'add-dilute-cards
        {--dry-run : Show what would be added, without saving anything}
        {--pills : Show the genes as pills}
        {--replace : Also replace text that dilute traits already have}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fills each trait in the Dilutes category with its chestnut, bay and black coats from the coat color chart.';

    /**
     * Execute the console command.
     */
    public function handle() {
        $categoryId = DB::table('feature_categories')->where('name', 'Dilutes')->value('id');
        if (!$categoryId) {
            $this->error('There is no trait category called "Dilutes".');

            return Command::FAILURE;
        }

        $rows = [];
        $updates = [];
        foreach (Genetics::chart() as $label => $coats) {
            // The chart says "Champagne (Ch)", but the trait is just "Champagne"
            $name = preg_replace('/ \(.*\)$/', '', $label);
            $traits = DB::table('features')->where('feature_category_id', $categoryId)->where('name', $name)->get(['id', 'description']);
            $list = implode(', ', array_map(fn ($coat) => $coat[0].' ('.$coat[1].')', $coats));

            if (!$traits->count()) {
                $rows[] = [$name, 'NOT FOUND', $list];
            }
            foreach ($traits as $trait) {
                if (trim((string) $trait->description) !== '' && !$this->option('replace')) {
                    $rows[] = [$name, 'Skipped, already has text', $list];
                    continue;
                }
                $html = $this->cards($coats);
                $updates[$trait->id] = ['description' => $html, 'parsed_description' => parse($html)];
                $rows[] = [$name, $this->option('dry-run') ? 'Would add' : 'Added', $list];
            }
        }

        if (!$this->option('dry-run')) {
            DB::transaction(function () use ($updates) {
                foreach ($updates as $id => $data) {
                    DB::table('features')->where('id', $id)->update($data);
                }
            });
        }

        $this->table(['Trait', 'Result', 'Coats'], $rows);
        $this->info(count($updates).' trait(s) '.($this->option('dry-run') ? 'would be filled in. Nothing was saved.' : 'filled in.'));

        return Command::SUCCESS;
    }

    /**
     * Writes the three coat boxes.
     *
     * @param array $coats chestnut, bay and black, each as [coat name, genes]
     *
     * @return string
     */
    private function cards($coats) {
        $html = '<div class="d-flex m-2">'."\n";
        foreach ($coats as $base => [$name, $genes]) {
            $footer = $this->option('pills') ? '<span class="badge badge-pill badge-secondary">'.e($genes).'</span>' : e($genes);
            $html .= '<div class="card text-center mx-2">'."\n"
                .'<div class="card-header">'.e($name).'</div>'."\n"
                .'<div class="card-body"><img src="'.self::IMAGES[$base].'" alt="'.e($name).'" width="1236" height="1054" /></div>'."\n"
                .'<div class="card-footer text-muted">'.$footer.'</div>'."\n"
                .'</div>'."\n";
        }

        return $html.'</div>';
    }

    /**
     * The picture for each base, in the order of the chart: chestnut, bay, black.
     */
    private const IMAGES = [
        'https://i.imgur.com/u8JFWQk.png',
        'https://i.imgur.com/11KzeHU.png',
        'https://i.imgur.com/sMcM8hL.png',
    ];
}
