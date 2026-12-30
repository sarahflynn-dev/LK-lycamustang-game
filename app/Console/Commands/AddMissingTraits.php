<?php

namespace App\Console\Commands;

use App\Helpers\Genetics;
use App\Models\Feature\Feature;
use App\Models\Feature\FeatureCategory;
use App\Models\Rarity;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AddMissingTraits extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'add-missing-traits
        {--dry-run : Show what would be added, without saving anything}
        {--category= : Only do one trait category, such as "Free Markings"}
        {--fill-blank : Also fill in traits that exist but have no text}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Adds a trait for each dilute, white marking, modifier, mutation, abnormality and free marking on the Genetics page that doesn\'t have one.';

    /**
     * Execute the console command.
     */
    public function handle() {
        $rarityId = Rarity::where('name', 'Common')->value('id') ?? Rarity::orderBy('sort')->value('id');
        if (!$rarityId) {
            $this->error('Traits need a rarity, and there aren\'t any yet.');

            return Command::FAILURE;
        }

        $traits = $this->traits();
        if ($only = $this->option('category')) {
            if (!isset($traits[$only])) {
                $this->error('Please pick one of these categories: '.implode(', ', array_keys($traits)).'.');

                return Command::FAILURE;
            }
            $traits = [$only => $traits[$only]];
        }

        $rows = [];
        $failed = false;
        $isDryRun = $this->option('dry-run');

        DB::transaction(function () use ($traits, $rarityId, $isDryRun, &$rows, &$failed) {
            foreach ($traits as $category => $group) {
                $categoryId = FeatureCategory::where('name', $category)->value('id');
                if (!$categoryId) {
                    $rows[] = [$category, '(all)', 'Skipped, no trait category with this name'];
                    $failed = true;
                    continue;
                }

                foreach ($group as $name => $text) {
                    // Trait names are only used once, so one in another category counts too
                    $trait = Feature::where('name', $name)->first();
                    if (!$trait) {
                        if (!$isDryRun) {
                            Feature::create([
                                'feature_category_id' => $categoryId,
                                'rarity_id'           => $rarityId,
                                'name'                => $name,
                                'description'         => $text,
                                'parsed_description'  => parse($text),
                                'is_visible'          => 1,
                            ]);
                        }
                        $rows[] = [$category, $name, $isDryRun ? 'Would add' : 'Added'];
                    } elseif ($this->option('fill-blank') && trim((string) $trait->description) === '') {
                        if (!$isDryRun) {
                            $trait->update(['description' => $text, 'parsed_description' => parse($text)]);
                        }
                        $rows[] = [$category, $name, $isDryRun ? 'Would fill in' : 'Filled in'];
                    }
                }
            }
        });

        if ($rows) {
            $this->table(['Category', 'Trait', 'Result'], $rows);
        } else {
            $this->info('Every trait is already there.');
        }
        if ($isDryRun) {
            $this->info('Nothing was saved.');
        }

        return $failed ? Command::FAILURE : Command::SUCCESS;
    }

    /**
     * Lists the traits on the Genetics page, with the text each one starts with.
     *
     * @return array trait name => text, by trait category
     */
    private function traits() {
        $traits = [];
        foreach (Genetics::chart() as $dilute => $coats) {
            $traits['Dilutes'][Genetics::traitName($dilute)] = AddDiluteCards::cards($coats);
        }
        foreach (['White Markings', 'Modifiers', 'Mutations'] as $group) {
            foreach (config('lorekeeper.genetics.guide')[$group] as $name => [$symbol, $description]) {
                $genes = str_contains($symbol, ',') ? 'Genes: '.$symbol : 'Genotype: '.$symbol.'_';
                $traits[$group][$name] = '<p>'.e($genes).'</p>'.($description ? '<p>'.e($description).'</p>' : '');
            }
        }
        foreach (['Abnormalities' => 'anomalies', 'Free Markings' => 'free_markings'] as $group => $list) {
            foreach (config('lorekeeper.genetics.'.$list) as $name => $description) {
                $traits[$group][$name] = $description ? '<p>'.e($description).'</p>' : null;
            }
        }

        return $traits;
    }
}
