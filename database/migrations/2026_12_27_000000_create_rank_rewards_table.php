<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * Rank Rewards extension (CH3RVB, Newt, Moif) 1.0.0.
     */
    public function up(): void {
        Schema::create('rank_rewards', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->string('name');
            $table->integer('rank_id')->unsigned()->index();
            $table->text('data')->nullable()->default(null);
            $table->boolean('is_active')->default(0);
            $table->unsignedTinyInteger('reward_time')->default(2);
            $table->timestamp('last_rewarded_at')->nullable()->default(null);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists('rank_rewards');
    }
};
