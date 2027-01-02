<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Players can choose a height as they submit a Geno.
     */
    public function up(): void {
        Schema::table('design_updates', function (Blueprint $table) {
            // In hands, the same as on mustangs
            $table->decimal('height', 3, 1)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::table('design_updates', function (Blueprint $table) {
            $table->dropColumn('height');
        });
    }
};
