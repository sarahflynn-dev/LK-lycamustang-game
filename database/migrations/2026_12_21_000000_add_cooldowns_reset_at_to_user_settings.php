<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        // When staff last reset the user's cooldowns. Breedings and failed chases before then don't count.
        Schema::table('user_settings', function (Blueprint $table) {
            $table->timestamp('cooldowns_reset_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::table('user_settings', function (Blueprint $table) {
            $table->dropColumn('cooldowns_reset_at');
        });
    }
};
