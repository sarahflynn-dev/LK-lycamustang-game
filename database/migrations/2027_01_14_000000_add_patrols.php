<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up() {
        // Where horses can be sent
        Schema::create('patrols', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 100);
            $table->unsignedInteger('location_id')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('minutes');
            $table->unsignedSmallInteger('energy')->default(0);
            // The stat that decides how it goes. Null always succeeds.
            $table->string('stat', 20)->nullable();
            $table->unsignedTinyInteger('difficulty')->default(0);
            $table->unsignedTinyInteger('event_chance')->default(100);
            $table->text('rewards')->nullable();
            $table->text('fail_rewards')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Something that can happen on a patrol. No patrol_id means on any of them.
        Schema::create('patrol_events', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('patrol_id')->nullable()->index();
            $table->string('name', 100);
            $table->text('text');
            $table->longText('choices');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // A patrol a user has sent out
        Schema::create('patrol_runs', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('patrol_id');
            $table->string('mustang_ids', 100);
            $table->string('character_ids', 100);
            // The group's best stats when it left, with any item's boost
            $table->text('stats');
            $table->unsignedInteger('item_id')->nullable();
            $table->unsignedSmallInteger('bonus')->default(0);
            $table->unsignedInteger('event_id')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->longText('result')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'finished_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down() {
        foreach (['patrol_runs', 'patrol_events', 'patrols'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
