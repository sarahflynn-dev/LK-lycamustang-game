<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::create('geno_presets', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 100);
            // The rarest base coat it can draw. Null for any.
            $table->unsignedInteger('rarity_id')->nullable();
            $table->unsignedTinyInteger('max_markings')->default(0);
            $table->unsignedTinyInteger('max_mutations')->default(0);
            $table->unsignedTinyInteger('max_anomalies')->default(0);
            // Null for either one
            $table->string('temperament', 20)->nullable();
            $table->timestamps();
        });

        // Room for more than one abnormality
        DB::statement('ALTER TABLE mustangs MODIFY anomaly VARCHAR(255) NULL');

        Schema::table('story_pages', function (Blueprint $table) {
            // What the player has to draw before the story carries on. Null for nothing.
            $table->text('art_prompt')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down() {
        Schema::table('story_pages', function (Blueprint $table) {
            $table->dropColumn('art_prompt');
        });
        DB::statement('UPDATE mustangs SET anomaly = LEFT(anomaly, 50)');
        DB::statement('ALTER TABLE mustangs MODIFY anomaly VARCHAR(50) NULL');
        Schema::dropIfExists('geno_presets');
    }
};
