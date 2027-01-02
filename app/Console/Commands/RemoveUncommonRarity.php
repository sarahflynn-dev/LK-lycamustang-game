<?php

namespace App\Console\Commands;

use App\Models\Rarity;
use App\Services\RarityService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RemoveUncommonRarity extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'remove-uncommon-rarity
        {--dry-run : Show what would change, without saving anything}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Changes everything that is Uncommon to Rare, then deletes the Uncommon rarity.';

    /**
     * Execute the console command.
     */
    public function handle() {
        $uncommon = Rarity::where('name', 'Uncommon')->first();
        if (!$uncommon) {
            $this->info('There is no Uncommon rarity, so there\'s nothing to do.');

            return Command::SUCCESS;
        }
        $rare = Rarity::where('name', 'Rare')->first();
        if (!$rare) {
            $this->error('There is no Rare rarity to change them to.');

            return Command::FAILURE;
        }

        $isDryRun = $this->option('dry-run');
        $names = DB::table('features')->where('rarity_id', $uncommon->id)->orderBy('id')->pluck('name')->all();
        $rows = [];

        DB::beginTransaction();
        foreach (self::TABLES as $table => $label) {
            if (!Schema::hasColumn($table, 'rarity_id')) {
                continue;
            }
            $query = DB::table($table)->where('rarity_id', $uncommon->id);
            $rows[] = [$label, $isDryRun ? $query->count() : $query->update(['rarity_id' => $rare->id])];
        }

        // Items that create a Geno can set its rarity too
        $count = 0;
        foreach (DB::table('item_tags')->where('data', 'like', '%rarity_id%')->get(['id', 'data']) as $tag) {
            $data = json_decode($tag->data, true);
            if (is_array($data) && ($data['rarity_id'] ?? null) == $uncommon->id) {
                $count++;
                if (!$isDryRun) {
                    $data['rarity_id'] = is_string($data['rarity_id']) ? (string) $rare->id : $rare->id;
                    DB::table('item_tags')->where('id', $tag->id)->update(['data' => json_encode($data)]);
                }
            }
        }
        $rows[] = ['Item tags', $count];

        if (!$isDryRun) {
            $service = new RarityService;
            if (!$service->deleteRarity($uncommon)) {
                DB::rollBack();
                $this->error($service->errors()->first().' Nothing was changed.');

                return Command::FAILURE;
            }
            // Closes the gap it leaves in the order
            Rarity::where('sort', '>', $uncommon->sort)->decrement('sort');
        }
        DB::commit();

        $this->table(['Uncommon to Rare', $isDryRun ? 'Would change' : 'Changed'], $rows);
        if ($names) {
            $this->line('Traits: '.implode(', ', $names).'.');
        }
        $this->info($isDryRun ? 'Uncommon would then be deleted. Nothing was saved.' : 'Uncommon was deleted.');

        return Command::SUCCESS;
    }

    /**
     * Everywhere a rarity can be set: table => what it's called in the results.
     */
    private const TABLES = [
        'features'       => 'Traits',
        'mustangs'       => 'Mustangs',
        'mustang_images' => 'Mustang images',
        'design_updates' => 'Design updates',
        'sightings'      => 'Sightings',
        'geno_presets'   => 'Geno presets',
    ];
}
