<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        // Facility breedings. Also counts each horse's breeding slots for the month.
        Schema::create('mustang_breedings', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->index();
            $table->unsignedInteger('sire_id')->index();
            $table->unsignedInteger('dam_id')->index();
            $table->json('items')->nullable();
            $table->json('geno_ids')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists('mustang_breedings');
    }
};
