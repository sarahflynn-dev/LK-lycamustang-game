<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * Rewards for reaching a level, given to the owner of the mustang or handler.
     */
    public function up(): void {
        Schema::table('levels', function (Blueprint $table) {
            // A JSON list of rewards, each with a type, id and quantity
            $table->text('rewards')->nullable()->default(null);
        });

        // Which levels each character has had the rewards for, so that they're only given once
        Schema::create('level_reward_logs', function (Blueprint $table) {
            $table->increments('id');
            $table->enum('character_type', ['mustang', 'handler']);
            $table->unsignedInteger('character_id');
            $table->unsignedInteger('level_id');
            $table->unsignedInteger('user_id');
            $table->timestamps();
            $table->unique(['character_type', 'character_id', 'level_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists('level_reward_logs');
        Schema::table('levels', function (Blueprint $table) {
            $table->dropColumn('rewards');
        });
    }
};
