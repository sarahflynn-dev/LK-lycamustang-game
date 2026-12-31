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
        // Each horse's energy, training and care. Made the first time a horse needs one.
        Schema::create('horse_states', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('mustang_id')->unique();
            // What it was at energy_at. It fills up over time from there. Null for full.
            $table->unsignedSmallInteger('energy')->nullable();
            $table->timestamp('energy_at')->nullable();
            foreach (['speed', 'stamina', 'strength', 'agility', 'trust'] as $stat) {
                $table->unsignedTinyInteger($stat)->default(0);
            }
            // Days in a row with all care done, and the last of them
            $table->unsignedInteger('care_streak')->default(0);
            $table->date('care_day')->nullable();
            $table->timestamps();
        });

        Schema::create('horse_activity_logs', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('mustang_id');
            $table->unsignedInteger('user_id');
            $table->string('type', 20);
            $table->string('action', 30);
            $table->integer('amount')->default(0);
            $table->unsignedInteger('item_id')->nullable();
            $table->date('day');
            $table->timestamps();
            $table->index(['mustang_id', 'day', 'type']);
        });

        Schema::create('facility_levels', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 100);
            $table->unsignedInteger('xp')->unique();
            $table->text('rewards')->nullable();
        });
        DB::table('facility_levels')->insert(['name' => 'Level 1', 'xp' => 0]);

        // Each level pays out once per player
        Schema::create('facility_level_claims', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('level_id');
            $table->timestamps();
            $table->unique(['user_id', 'level_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down() {
        foreach (['facility_level_claims', 'facility_levels', 'horse_activity_logs', 'horse_states'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
