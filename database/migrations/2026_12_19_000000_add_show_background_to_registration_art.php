<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Whether the mustang's background shows behind a piece of registration artwork.
     * The owner chooses when registering; base artwork always has it.
     */
    public function up(): void {
        Schema::table('design_updates', function (Blueprint $table) {
            $table->boolean('show_background')->default(1);
        });
        Schema::table('mustang_images', function (Blueprint $table) {
            $table->boolean('show_background')->default(1);
        });
    }

    public function down(): void {
        Schema::table('design_updates', function (Blueprint $table) {
            $table->dropColumn('show_background');
        });
        Schema::table('mustang_images', function (Blueprint $table) {
            $table->dropColumn('show_background');
        });
    }
};
