<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up() {
        $this->rename(self::NAMES);
    }

    /**
     * Reverse the migrations.
     */
    public function down() {
        $this->rename(array_flip(self::NAMES));
    }

    /**
     * Renames coats in everything staff have written, and in horses' phenotypes.
     *
     * @param array $names
     */
    private function rename($names) {
        // All at once and longest first, so a new name isn't mistaken for an old one. Capitals matter: the feed page's "portabella mushrooms" stay
        uksort($names, fn ($a, $b) => strlen($b) <=> strlen($a));
        $pattern = '/(?<![A-Za-z])('.implode('|', array_keys($names)).')(?![A-Za-z])/';

        foreach (self::COLUMNS as $table => $columns) {
            foreach (DB::table($table)->orderBy('id')->get(array_merge(['id'], $columns)) as $row) {
                $new = [];
                foreach ($columns as $column) {
                    $text = $row->$column === null ? null : preg_replace_callback($pattern, fn ($match) => $names[$match[1]], $row->$column);
                    if ($text !== null && $text !== $row->$column) {
                        $new[$column] = $text;
                    }
                }
                if ($new) {
                    DB::table($table)->where('id', $row->id)->update($new);
                }
            }
        }
    }

    /**
     * Old name => new name.
     */
    private const NAMES = [
        'Toadstool'        => 'Oyster',
        'Portabella'       => 'Oyster Bay',
        'Truffle'          => 'Black Oyster',
        'Waxed Oyster Bay' => 'Waxed Bay',
        'Wither Black'     => 'Waxy Black',
    ];

    /**
     * Where coat names are written.
     */
    private const COLUMNS = [
        'features'   => ['description', 'parsed_description'],
        'site_pages' => ['text', 'parsed_text'],
        'news'       => ['text', 'parsed_text'],
        'sales'      => ['text', 'parsed_text'],
        'mustangs'   => ['phenotype'],
        'sightings'  => ['name', 'description', 'phenotype'],
    ];
};
