<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::table('characters', function (Blueprint $table) {
            // The owner's choice. is_visible is the staff one, so that neither can undo the other.
            $table->boolean('is_public')->default(1);
            // How many apparel slots have been bought, on top of the free ones
            $table->unsignedInteger('bought_slots')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::table('characters', function (Blueprint $table) {
            $table->dropColumn(['is_public', 'bought_slots']);
        });
    }
};
