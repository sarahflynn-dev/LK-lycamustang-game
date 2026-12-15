<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * The status message can hold HTML now, which needs more room than its 500 visible characters.
     */
    public function up(): void {
        DB::statement('ALTER TABLE site_statuses MODIFY message TEXT NULL');
    }

    public function down(): void {
        DB::statement('ALTER TABLE site_statuses MODIFY message VARCHAR(500) NULL');
    }
};
