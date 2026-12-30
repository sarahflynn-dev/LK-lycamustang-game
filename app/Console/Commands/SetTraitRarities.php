<?php

namespace App\Console\Commands;

use App\Models\Feature\Feature;
use App\Models\Rarity;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SetTraitRarities extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'set-trait-rarities
        {--dry-run : Show what would change, without saving anything}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Adds any missing traits, then sets each trait\'s rarity from the lists in config/lorekeeper/genetics.php.';

    /**
     * Execute the console command.
     */
    public function handle() {
        $isDryRun = $this->option('dry-run');
        $this->line('Missing traits:');
        if ($this->call('add-missing-traits', ['--dry-run' => $isDryRun]) !== Command::SUCCESS) {
            return Command::FAILURE;
        }

        $lists = config('lorekeeper.genetics.rarities');
        $missing = array_diff(array_keys($lists), Rarity::pluck('name')->all(), ['Uncommon']);
        if ($missing) {
            $this->error('Please add these rarities first: '.implode(', ', $missing).'.');

            return Command::FAILURE;
        }

        $rows = [];
        $unlisted = [];
        $count = 0;
        DB::transaction(function () use ($lists, $isDryRun, &$rows, &$unlisted, &$count) {
            if (!Rarity::where('name', 'Uncommon')->exists()) {
                $rows[] = ['Uncommon', '', 'New rarity'];
                if (!$isDryRun) {
                    // Uncommon goes right after Common, so everything above that moves up one
                    $sort = Rarity::where('name', 'Common')->value('sort') + 1;
                    Rarity::where('sort', '>=', $sort)->increment('sort');
                    Rarity::create(['name' => 'Uncommon', 'color' => '5f6f2f', 'sort' => $sort]);
                }
            }

            $rarities = Rarity::pluck('id', 'name');
            foreach ($lists as $rarity => $names) {
                foreach ($names as $name) {
                    $trait = Feature::where('name', $name)->with('rarity')->first();
                    $old = $trait ? $trait->rarity?->name : ($isDryRun ? 'New trait' : null);
                    if (!$old && !$trait) {
                        $rows[] = [$name, '', 'Not found'];
                        continue;
                    }
                    if ($old === $rarity) {
                        continue;
                    }
                    if (!$isDryRun) {
                        $trait->update(['rarity_id' => $rarities[$rarity]]);
                    }
                    $rows[] = [$name, $old, $rarity];
                    $count++;
                }
            }
            $unlisted = Feature::whereNotIn('name', array_merge(...array_values($lists)))->orderBy('id')->pluck('name')->all();
        });

        $this->line('Rarities:');
        if ($rows) {
            $this->table(['Trait', 'From', 'To'], $rows);
        }
        $this->info($count.' trait(s) '.($isDryRun ? 'would change. Nothing was saved.' : 'changed.'));
        if ($unlisted) {
            $this->line('Not on the lists, so left as they are: '.implode(', ', $unlisted).'.');
        }

        return Command::SUCCESS;
    }
}
