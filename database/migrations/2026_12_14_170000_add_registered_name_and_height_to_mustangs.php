<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::table('mustangs', function (Blueprint $table) {
            $table->string('registered_name', 100)->nullable()->index();
            // In hands. The decimal is inches, so it only goes up to .3
            $table->decimal('height', 3, 1)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::table('mustangs', function (Blueprint $table) {
            $table->dropColumn(['registered_name', 'height']);
        });
    }
};
