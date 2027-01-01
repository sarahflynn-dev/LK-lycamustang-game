<?php

namespace App\Console\Commands;

use App\Helpers\Genetics;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class UpdateMushroomGene extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'update-mushroom-gene
        {--dry-run : Show what would change, without saving anything}
        {--undo : Put back what was there before the last time this was run}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Changes the Mushroom gene from Mu to msf in everything that\'s already saved: horses, sightings, coat traits, the genetics page and Geno Studio items.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle() {
        if ($this->option('undo')) {
            return $this->undo();
        }

        $rows = [];
        $changes = [];
        $add = function ($table, $row, $label, $new, $note = '') use (&$rows, &$changes) {
            $new = array_filter($new, fn ($value, $column) => $value !== $row->$column, ARRAY_FILTER_USE_BOTH);
            if ($new) {
                $changes[] = ['table' => $table, 'id' => $row->id, 'old' => array_intersect_key((array) $row, $new), 'new' => $new];
                $rows[] = [$label, ($this->option('dry-run') ? 'Would change' : 'Changed').$note];
            }
        };

        // Horses and sightings. One copy used to be enough to show, and now it's only carried
        foreach (['mustangs' => 'Horse', 'sightings' => 'Sighting'] as $table => $type) {
            foreach (DB::table($table)->whereRaw('BINARY genotype LIKE ?', ['%Mu%'])->orderBy('id')->get(['id', 'name', 'genotype', 'phenotype']) as $row) {
                $genotype = preg_replace(['/(?<![A-Za-z])MuMu(?![A-Za-z])/', '/(?<![A-Za-z])(nMu|Mun|Mu_?)(?![A-Za-z_])/'], ['msfmsf', 'nmsf'], $row->genotype);
                $new = Genetics::read($genotype);
                // How the site described it when one copy was enough, to tell whether someone wrote their own
                $old = Genetics::read(preg_replace('/\bnmsf\b/', 'msfmsf', $genotype));
                $note = '';
                $isAutomatic = !$new['errors'] && trim((string) $row->phenotype) === $old['phenotype'];
                if ($new['errors']) {
                    $note = ', but the genotype still can\'t be read. Please check it: '.$genotype;
                } elseif (!$isAutomatic && trim((string) $row->phenotype) !== '') {
                    $note = ', but its phenotype was written by hand. Please check it: '.$row->phenotype;
                }
                $add($table, $row, $type.' '.$row->id.($row->name ? ' ('.$row->name.')' : ''), ['genotype' => $genotype] + ($isAutomatic ? ['phenotype' => $new['phenotype']] : []), $note);
            }
        }

        foreach (DB::table('features')->whereRaw('BINARY description LIKE ? OR BINARY parsed_description LIKE ?', ['%Mu%', '%Mu%'])->orderBy('id')->get(['id', 'name', 'description', 'parsed_description']) as $row) {
            $add('features', $row, 'Trait: '.$row->name, ['description' => $this->text($row->description), 'parsed_description' => $this->text($row->parsed_description)]);
        }

        foreach (DB::table('site_pages')->where('key', 'genetics')->get(['id', 'title', 'text', 'parsed_text']) as $row) {
            $add('site_pages', $row, 'Page: '.$row->title, ['text' => $this->page($row->text), 'parsed_text' => $this->page($row->parsed_text)]);
        }

        foreach (DB::table('item_tags')->whereRaw('BINARY data LIKE ?', ['%mushroom:Mu"%'])->get(['id', 'item_id', 'data']) as $row) {
            $add('item_tags', $row, 'Item: '.DB::table('items')->where('id', $row->item_id)->value('name'), ['data' => str_replace('"mushroom:Mu"', '"mushroom:msf"', $row->data)]);
        }

        if (!$changes) {
            $this->info('Nothing needs changing.');

            return Command::SUCCESS;
        }
        if (!$this->option('dry-run')) {
            // The old values are kept first, so --undo can bring them back
            File::ensureDirectoryExists($this->folder());
            File::put($this->folder().'/'.now()->format('Y-m-d-His-u').'.json', json_encode($changes, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
            DB::transaction(function () use ($changes) {
                foreach ($changes as $change) {
                    DB::table($change['table'])->where('id', $change['id'])->update($change['new']);
                }
            });
        }

        $this->table(['What', 'Result'], $rows);
        $this->info($this->option('dry-run') ? 'Nothing was saved. Run it again without --dry-run to save.' : 'Saved. To put everything back, run it again with --undo.');

        return Command::SUCCESS;
    }

    /**
     * Puts back what the last run changed. Anything edited since then is left alone.
     *
     * @return int
     */
    private function undo() {
        $file = collect(File::glob($this->folder().'/*.json'))->sort()->last();
        if (!$file) {
            $this->error('There\'s nothing to undo.');

            return Command::FAILURE;
        }

        $rows = [];
        $changes = json_decode(File::get($file), true, 512, JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($changes, &$rows) {
            foreach ($changes as $change) {
                $row = (array) DB::table($change['table'])->where('id', $change['id'])->first();
                $isSame = $row && array_intersect_key($row, $change['new']) == $change['new'];
                if ($isSame && !$this->option('dry-run')) {
                    DB::table($change['table'])->where('id', $change['id'])->update($change['old']);
                }
                $rows[] = [$change['table'].' '.$change['id'], $isSame ? ($this->option('dry-run') ? 'Would put back' : 'Put back') : 'Skipped, it was changed or deleted since'];
            }
        });
        if (!$this->option('dry-run')) {
            // So that undoing again goes back one more run
            File::move($file, $file.'.undone');
        }
        $this->table(['What', 'Result'], $rows);

        return Command::SUCCESS;
    }

    /**
     * Changes the gene in a piece of text. Only the gene is touched, not words that start with "Mu".
     *
     * @param string|null $text
     *
     * @return string|null
     */
    private function text($text) {
        return $text === null ? null : preg_replace(
            ['/(?<![A-Za-z])nMu(?![A-Za-z])/', '/(?<![A-Za-z])MuMu(?![A-Za-z])/', '/(?<![A-Za-z])Mu_/'],
            ['nmsf', 'msfmsf', 'msfmsf'],
            $text
        );
    }

    /**
     * Changes the genetics page: the gene, and a note under the Mushroom heading.
     *
     * @param string|null $text
     *
     * @return string|null
     */
    private function page($text) {
        if ($text === null) {
            return null;
        }
        // The heading names the gene, such as "Mushroom (Mu_)" followed by a list. The chart has the base genes first
        $text = preg_replace('/Mushroom \(Mu_?\)/', 'Mushroom (msf_)', $text);
        if (!str_contains($text, self::NOTE)) {
            $text = preg_replace('/(Mushroom \(msf_\)(?:\s|<\/?(?:strong|b|span|p|h\d)\b[^>]*>)*<ul[^>]*>.*?)(\s*<\/ul>)/s', '$1'."\n".'<li>'.self::NOTE.'</li>$2', $text, 1);
        }

        return $this->text($text);
    }

    /**
     * Where the old values are kept. It isn't sent to GitHub.
     *
     * @return string
     */
    private function folder() {
        return storage_path('app/mushroom-gene');
    }

    /**
     * What's added to the genetics page, under Mushroom.
     */
    private const NOTE = 'Needs two copies to show (msfmsf). One copy (nmsf) is carried.';
}
