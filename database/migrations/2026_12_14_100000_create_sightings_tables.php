<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up() {
        // Details that belong to the horse itself, and so stay with it when its design changes
        Schema::table('mustangs', function (Blueprint $table) {
            $table->string('breed', 100)->nullable();
            $table->string('sex', 20)->nullable();
            $table->string('temperament', 20)->nullable();
            $table->string('genotype', 500)->nullable();
            $table->string('phenotype', 500)->nullable();
        });

        Schema::create('sightings', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 100);
            $table->string('rarity', 20);
            $table->text('description')->nullable();
            $table->string('image_hash', 10)->nullable();
            $table->string('image_extension', 5)->nullable();

            // Hidden from players until the mustang is caught
            $table->string('breed', 100);
            $table->string('sex', 20);
            $table->string('temperament', 20);
            $table->string('genotype', 500);
            $table->string('phenotype', 500);

            $table->enum('status', ['pool', 'active', 'caught', 'claimed'])->default('pool')->index();
            $table->timestamp('released_at')->nullable();
            $table->integer('user_id')->unsigned()->nullable()->index();
            $table->timestamp('caught_at')->nullable();
            $table->integer('mustang_id')->unsigned()->nullable();
            $table->timestamps();
        });

        Schema::create('sighting_attempts', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sighting_id')->unsigned()->index();
            $table->integer('user_id')->unsigned();
            $table->text('scenarios');
            $table->tinyInteger('rolls_passed')->unsigned()->default(0);
            $table->enum('status', ['active', 'failed', 'caught', 'lost'])->default('active');
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down() {
        Schema::dropIfExists('sighting_attempts');
        Schema::dropIfExists('sightings');
        Schema::table('mustangs', function (Blueprint $table) {
            $table->dropColumn(['breed', 'sex', 'temperament', 'genotype', 'phenotype']);
        });
    }
};
