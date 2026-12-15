<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * Rarity Icons extension (perappu) 3.0.0.
     */
    public function up(): void {
        Schema::table('rarities', function (Blueprint $table) {
            $table->boolean('has_icon')->default(0);
            $table->string('icon_hash', 10)->nullable()->default(null);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::table('rarities', function (Blueprint $table) {
            $table->dropColumn(['has_icon', 'icon_hash']);
        });
    }
};
