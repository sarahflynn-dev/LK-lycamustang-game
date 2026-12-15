<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * Selected Character extension (itinerare) 1.0.1, for mustangs.
     */
    public function up(): void {
        Schema::table('user_settings', function (Blueprint $table) {
            $table->integer('selected_mustang_id')->unsigned()->nullable()->default(null);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::table('user_settings', function (Blueprint $table) {
            $table->dropColumn('selected_mustang_id');
        });
    }
};
