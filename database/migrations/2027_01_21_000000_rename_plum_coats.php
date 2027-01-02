<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up() {
        $this->rename('Plum', 'Sherry');
    }

    /**
     * Reverse the migrations.
     */
    public function down() {
        $this->rename('Sherry', 'Plum');
    }

    /**
     * Renames the Cherry Smoke coats: Plum, Plum Bay and Plum Black.
     *
     * @param string $old
     * @param string $new
     */
    private function rename($old, $new) {
        foreach (self::COLUMNS as $table => $columns) {
            foreach (DB::table($table)->orderBy('id')->get(array_merge(['id'], $columns)) as $row) {
                $changes = [];
                foreach ($columns as $column) {
                    $text = $row->$column === null ? null : preg_replace('/(?<![A-Za-z])'.$old.'(?![A-Za-z])/', $new, $row->$column);
                    if ($text !== null && $text !== $row->$column) {
                        $changes[$column] = $text;
                    }
                }
                if ($changes) {
                    DB::table($table)->where('id', $row->id)->update($changes);
                }
            }
        }
    }

    /**
     * Where coat names are written. News, sales and names are left out, since "Plum" could be a horse there.
     */
    private const COLUMNS = [
        'features'   => ['description', 'parsed_description'],
        'site_pages' => ['text', 'parsed_text'],
        'mustangs'   => ['phenotype'],
        'sightings'  => ['phenotype'],
    ];
};
