<?php

namespace App\Console\Commands;

use App\Models\Item\Item;
use App\Models\Item\ItemTag;
use App\Models\Item\ItemTagType;
use App\Services\HorseManager;
use App\Services\Item\BreedingTagService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AddTagItems extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'add-tag-items
        {--dry-run : Show what would be added, without saving anything}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Adds an unreleased starter item for each built-in item tag that no item has yet.';

    /**
     * Execute the console command.
     */
    public function handle() {
        $isDryRun = $this->option('dry-run');
        $rows = [];

        DB::transaction(function () use ($isDryRun, &$rows) {
            $used = ItemTag::whereIn('item_id', Item::select('id'))->get();
            foreach (ItemTagType::types() as $tag => $type) {
                $existing = $used->where('tag', $tag);
                if ($tag == 'care') {
                    // Each kind of care needs its own item
                    foreach (HorseManager::CARE as $action => $care) {
                        if (!$existing->contains(fn ($itemTag) => ($itemTag->data['action'] ?? null) == $action)) {
                            $rows[] = $this->add($tag, $type['name'].': '.ucfirst($action), ['action' => $action], true, $isDryRun);
                        }
                    }
                } elseif ($existing->isEmpty()) {
                    // Tags with no settings work right away. The rest are turned on once staff fill in their settings
                    $itemTag = new ItemTag(['tag' => $tag]);
                    $rows[] = $this->add($tag, $type['name'], null, $itemTag->service instanceof BreedingTagService, $isDryRun);
                }
            }
        });

        if (!$rows) {
            $this->info('Every item tag already has an item.');

            return Command::SUCCESS;
        }
        $this->table(['Tag', 'Item', 'Result'], $rows);
        $this->info($isDryRun ? 'Nothing was saved.' : 'New items are unreleased. Edit them in the admin panel, under Items.');

        return Command::SUCCESS;
    }

    /**
     * Adds an item with a tag, unless another item already has its name.
     *
     * @param string     $tag
     * @param string     $name
     * @param array|null $data     the tag's settings
     * @param bool       $isReady  whether the tag can be turned on as it is
     * @param bool       $isDryRun
     *
     * @return array the row to show
     */
    private function add($tag, $name, $data, $isReady, $isDryRun) {
        if (Item::where('name', $name)->exists()) {
            return [$tag, $name, 'Skipped: an item has this name. Add the tag to it yourself'];
        }
        if (!$isDryRun) {
            $item = Item::create(['name' => $name, 'has_image' => 0, 'is_released' => 0, 'allow_transfer' => 1, 'data' => '{}']);
            ItemTag::create(['item_id' => $item->id, 'tag' => $tag, 'data' => $data ? json_encode($data) : null, 'is_active' => $isReady]);
        }

        return [$tag, $name, ($isDryRun ? 'Would add' : 'Added').($isReady ? '' : '. Fill in the tag\'s settings and turn it on')];
    }
}
