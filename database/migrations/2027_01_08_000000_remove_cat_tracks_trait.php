<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        // Cat-tracks isn't one of the breed's markings any more. A mustang that already has it keeps it,
        // because the trait can't be deleted while it's in use.
        DB::table('features')->where('name', 'Cat-tracks')
            ->whereNotIn('id', DB::table('mustang_features')->select('feature_id'))
            ->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        // The trait had no text or picture, so it can be added again by hand if it's ever needed
    }
};
