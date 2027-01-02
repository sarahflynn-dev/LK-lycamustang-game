<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up() {
        // An approval can list everything staff changed, including a long genotype and phenotype
        DB::statement('ALTER TABLE notifications MODIFY data TEXT NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down() {
        // Shortening one would break it, so any that are too long are deleted
        DB::table('notifications')->whereRaw('CHAR_LENGTH(data) > 1024')->delete();
        DB::statement('ALTER TABLE notifications MODIFY data VARCHAR(1024) NULL');
    }
};
