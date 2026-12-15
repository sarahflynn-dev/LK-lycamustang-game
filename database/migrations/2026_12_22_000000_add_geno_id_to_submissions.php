<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        // The Geno a claim edits. Each Geno can be edited by three claims.
        Schema::table('submissions', function (Blueprint $table) {
            $table->unsignedInteger('geno_id')->nullable()->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropColumn('geno_id');
        });
    }
};
