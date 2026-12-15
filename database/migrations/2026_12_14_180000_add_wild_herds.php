<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        // Users without a Facility look after a wild herd.
        Schema::table('user_settings', function (Blueprint $table) {
            $table->boolean('has_facility')->default(0);
            $table->string('herd_name', 50)->nullable();
        });
        Schema::table('missions', function (Blueprint $table) {
            $table->boolean('facility_only')->default(0);
        });
        // Saved with the entry, so it's still reviewed as a wild herd entry if its owner opens a Facility afterwards.
        Schema::table('submissions', function (Blueprint $table) {
            $table->boolean('is_wild_herd')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::table('user_settings', function (Blueprint $table) {
            $table->dropColumn(['has_facility', 'herd_name']);
        });
        Schema::table('missions', function (Blueprint $table) {
            $table->dropColumn('facility_only');
        });
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropColumn('is_wild_herd');
        });
    }
};
