<?php

namespace App\Console\Commands;

use App\Models\WorldExpansion\Flora;
use App\Models\WorldExpansion\FloraCategory;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ImportFlora extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import-flora
        {--dry-run : Show what would be added, without saving anything}
        {--replace : Also overwrite flora and categories this site already has}
        {--export : Save this site\'s flora to data/flora instead, to import on another site}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Adds the flora and flora categories saved in data/flora, with their pictures. Ones this site already has are skipped.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle() {
        return $this->option('export') ? $this->export() : $this->import();
    }

    /**
     * Saves this site's flora to data/flora.
     *
     * @return int
     */
    private function export() {
        $folder = $this->folder();
        File::ensureDirectoryExists($folder);
        // Pictures from the last export, in case any were removed since
        foreach (File::glob($folder.'/*-image.*') as $file) {
            File::delete($file);
        }
        foreach (File::glob($folder.'/*-th.*') as $file) {
            File::delete($file);
        }

        $data = ['categories' => [], 'flora' => []];
        foreach (FloraCategory::orderBy('id')->get() as $category) {
            $data['categories'][] = $category->only(self::COLUMNS) + $this->exportImages($category, 'category');
        }
        foreach (Flora::with('category')->orderBy('id')->get() as $flora) {
            $data['flora'][] = $flora->only(self::COLUMNS) + [
                'scientific_name' => $flora->scientific_name,
                'is_active'       => (int) $flora->is_active,
                'category'        => $flora->category?->name,
            ] + $this->exportImages($flora, 'flora');
        }
        File::put($folder.'/flora.json', json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");
        $this->info('Saved '.count($data['flora']).' flora and '.count($data['categories']).' categories to data/flora.');

        return Command::SUCCESS;
    }

    /**
     * Adds the flora in data/flora to this site.
     *
     * @return int
     */
    private function import() {
        $file = $this->folder().'/flora.json';
        $data = File::exists($file) ? json_decode(File::get($file), true) : null;
        if (!is_array($data)) {
            $this->error('data/flora/flora.json is missing or can\'t be read. Nothing was changed.');

            return Command::FAILURE;
        }

        $rows = [];
        DB::transaction(function () use ($data, &$rows) {
            foreach ($data['categories'] as $entry) {
                $rows[] = ['Category', $entry['name'], $this->save(FloraCategory::class, $entry, [])];
            }
            foreach ($data['flora'] as $entry) {
                $rows[] = ['Flora', $entry['name'], $this->save(Flora::class, $entry, [
                    'scientific_name' => $entry['scientific_name'],
                    'is_active'       => $entry['is_active'],
                    'category_id'     => $entry['category'] ? FloraCategory::where('name', $entry['category'])->value('id') : null,
                ])];
            }
        });

        $this->table(['Type', 'Name', 'Result'], $rows);
        if ($this->option('dry-run')) {
            $this->info('Nothing was saved. Run it again without --dry-run to save.');
        }

        return Command::SUCCESS;
    }

    /**
     * Adds one flora or category, or updates it if it exists and --replace is on.
     *
     * @param string $class
     * @param array  $entry
     * @param array  $extra
     *
     * @return string what happened
     */
    private function save($class, $entry, $extra) {
        // Names have to be unique, even among deleted ones
        $model = $class::withoutGlobalScopes()->where('name', $entry['name'])->first();
        if ($model?->deleted_at) {
            return 'Skipped, was deleted on this site';
        }
        if ($model && !$this->option('replace')) {
            return 'Skipped, already here';
        }
        $exists = (bool) $model;
        if ($this->option('dry-run')) {
            return $exists ? 'Would replace' : 'Would add';
        }

        $model ??= new $class;
        $model->fill(Arr::only($entry, self::COLUMNS) + $extra + ['parsed_description' => $entry['description'] ? parse($entry['description']) : null])->save();

        foreach (['image' => ['image_extension', 'imageFileName'], 'thumb' => ['thumb_extension', 'thumbFileName']] as $key => [$column, $fileName]) {
            // An entry saved without a picture leaves the one this site has
            if (!($entry[$key] ?? null)) {
                continue;
            }
            $source = $this->folder().'/'.basename($entry[$key]);
            if (!File::exists($source)) {
                throw new \Exception('The picture '.$entry[$key].' is missing from data/flora. Nothing was saved.');
            }
            $model->update([$column => File::extension($source)]);
            File::ensureDirectoryExists($model->imagePath);
            File::copy($source, $model->imagePath.'/'.$model->$fileName);
        }

        return $exists ? 'Replaced' : 'Added';
    }

    /**
     * Copies a flora or category's pictures to data/flora.
     *
     * @param Flora|FloraCategory $model
     * @param string              $prefix
     *
     * @return array the file names, or nulls
     */
    private function exportImages($model, $prefix) {
        $files = [];
        foreach (['image' => ['image_extension', 'imageFileName'], 'thumb' => ['thumb_extension', 'thumbFileName']] as $key => [$column, $fileName]) {
            $source = $model->imagePath.'/'.$model->$fileName;
            $files[$key] = $model->$column && File::exists($source) ? $prefix.'-'.$model->$fileName : null;
            if ($files[$key]) {
                File::copy($source, $this->folder().'/'.$files[$key]);
            }
        }

        return $files;
    }

    /**
     * Where the saved flora is.
     *
     * @return string
     */
    private function folder() {
        return base_path('data/flora');
    }
    /**
     * The columns that are copied. IDs aren't, because they can differ between sites.
     */
    private const COLUMNS = ['name', 'summary', 'description', 'sort'];
}
