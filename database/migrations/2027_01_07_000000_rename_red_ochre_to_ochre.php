<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        // The coat is now just "Ochre", including where it's already been written down
        foreach (['site_pages' => ['text', 'parsed_text'], 'mustangs' => ['phenotype'], 'sightings' => ['phenotype']] as $table => $columns) {
            foreach ($columns as $column) {
                DB::table($table)->where($column, 'like', '%Red Ochre%')->update([
                    $column => DB::raw("REPLACE(`{$column}`, 'Red Ochre', 'Ochre')"),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        // The old name can't be told apart from other uses of "Ochre", so there's nothing to put back
    }
};
