<?php

namespace App\Console\Commands;

use App\Models\Feature\Feature;
use App\Models\Feature\FeatureCategory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class FillTraitLayouts extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fill-trait-layouts
        {--dry-run : Show what would change, without saving anything}
        {--only= : Only do one trait, such as "Sabino"}
        {--replace : Also overwrite traits that already have the layout or a picture}
        {--undo : Put back the text from before the last time this was run}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Gives white marking, modifier and mutation traits the gene card and expression pictures, using the text in data/traits/layouts.php.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle() {
        return $this->option('undo') ? $this->undo() : $this->fill();
    }

    /**
     * Writes the layout to each trait.
     *
     * @return int
     */
    private function fill() {
        $rows = [];
        $changes = [];
        foreach (require base_path('data/traits/layouts.php') as $category => $layouts) {
            $categoryId = FeatureCategory::where('name', $category)->value('id');
            $traits = $categoryId ? Feature::where('feature_category_id', $categoryId)->orderBy('name')->get() : collect();

            foreach ($traits as $trait) {
                if ($this->option('only') && strcasecmp($trait->name, $this->option('only'))) {
                    continue;
                }
                if (!isset($layouts[$trait->name])) {
                    $result = 'Skipped, not in data/traits/layouts.php';
                } elseif (!$this->option('replace') && Str::contains($trait->description, ['Minimum Expression', '<img'])) {
                    $result = 'Skipped, already has the layout or a picture';
                } else {
                    $changes[] = [$trait, $this->html($trait->name, $layouts[$trait->name])];
                    $result = $this->option('dry-run') ? 'Would fill in' : 'Filled in';
                }
                $rows[] = [$category, $trait->name, $result];
            }
        }
        if (!$rows) {
            $this->error('No matching traits were found. Nothing was changed.');

            return Command::FAILURE;
        }

        if ($changes && !$this->option('dry-run')) {
            // The old text is kept first, so --undo can bring it back
            File::ensureDirectoryExists($this->folder());
            $file = $this->folder().'/'.now()->format('Y-m-d-His-u').'.json';
            File::put($file, json_encode(collect($changes)->map(fn ($change) => $change[0]->only(['id', 'name', 'description', 'parsed_description']))->all(), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));

            DB::transaction(function () use ($changes) {
                foreach ($changes as [$trait, $html]) {
                    $trait->update(['description' => $html, 'parsed_description' => parse($html)]);
                }
            });
        }

        $this->table(['Category', 'Trait', 'Result'], $rows);
        if ($this->option('dry-run')) {
            $this->info('Nothing was saved. Run it again without --dry-run to save.');
        } elseif ($changes) {
            $this->info(count($changes).' filled in. To put the old text back, run it again with --undo.');
        }

        return Command::SUCCESS;
    }

    /**
     * Puts back the text saved by the last run.
     *
     * @return int
     */
    private function undo() {
        $file = collect(File::glob($this->folder().'/*.json'))->sort()->last();
        if (!$file) {
            $this->error('There\'s nothing to undo.');

            return Command::FAILURE;
        }

        $traits = json_decode(File::get($file), true, 512, JSON_THROW_ON_ERROR);
        if ($this->option('dry-run')) {
            $this->info('Would put back the old text of: '.collect($traits)->pluck('name')->join(', ').'. Nothing was saved.');

            return Command::SUCCESS;
        }
        DB::transaction(function () use ($traits) {
            foreach ($traits as $trait) {
                Feature::where('id', $trait['id'])->first()?->update(['description' => $trait['description'], 'parsed_description' => $trait['parsed_description']]);
            }
        });
        // So that undoing again goes back one more run
        File::move($file, $file.'.undone');
        $this->info('Put back the old text of '.count($traits).' traits.');

        return Command::SUCCESS;
    }

    /**
     * Builds a trait's description.
     *
     * @param string $name
     * @param array  $layout
     *
     * @return string
     */
    private function html($name, $layout) {
        $effects = '';
        foreach (['Eyes', 'Mane &amp; Tail', 'Skin', 'Hooves'] as $part) {
            $effects .= '<li><strong>'.$part.':</strong> '.($layout['effects'][$part] ?? 'To be added')."</li>\n";
        }
        $notes = '';
        foreach ($layout['notes'] ?? [] as $note) {
            $notes .= '<li>'.$note."</li>\n";
        }
        $pictures = '';
        foreach (['min' => 'Minimum Expression', 'max' => 'Maximum Expression'] as $key => $title) {
            [$source, $caption] = $layout[$key] ?? self::PLAIN_HORSE;
            $pictures .= '<div class="card text-center mx-2">
<div class="card-header">'.$title.'</div>
<div class="card-body"><img src="'.$source.'" alt="'.e($name.', '.strtolower($title)).'" width="400" /></div>
<div class="card-footer text-muted">'.$caption.'</div>
</div>
';
        }

        return '<div class="justify-items-center">
<div class="card mx-2">
<div class="card-header"><i class="fas fa-dna">&nbsp;</i> '.e($name).' ('.$layout['genes'].')</div>
<div class="card-body">
<ul>
<li><strong>Allele:</strong> '.$layout['allele'].'</li>
<li><strong>Locus:</strong> '.($layout['locus'] ?? 'None').'</li>
<li><strong>Effect(s)</strong>
<ul class="small">
'.$effects.'</ul>
</li>
<li><strong>Description:</strong> '.$layout['description'].($notes ? "\n<ul class=\"small\">\n".$notes.'</ul>
' : '').'</li>
</ul>
</div>
</div>
<hr />
<div class="d-flex justify-content-around m-2">
'.$pictures.'</div>
</div>';
    }

    /**
     * Where the old text is kept. It isn't sent to GitHub.
     *
     * @return string
     */
    private function folder() {
        return storage_path('app/trait-layouts');
    }

    /**
     * The picture used until a trait has its own.
     */
    private const PLAIN_HORSE = ['https://i.imgur.com/u8JFWQk.png', 'N/A'];
}
