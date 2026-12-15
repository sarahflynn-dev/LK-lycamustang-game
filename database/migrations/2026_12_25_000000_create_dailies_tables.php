<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * Dailies extension (Cylunny) 2.0.1: the original's eight migrations in one.
     */
    public function up(): void {
        Schema::create('daily', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->string('name');
            $table->string('type')->default('Button');
            $table->text('description')->nullable()->default(null);
            $table->text('parsed_description')->nullable()->default(null);
            $table->boolean('has_image')->default(0);
            $table->boolean('has_button_image')->default(0);
            $table->integer('sort')->unsigned()->default(0);
            $table->boolean('is_active')->default(1);
            $table->boolean('is_timed_daily')->default(false);
            $table->timestamp('start_at')->nullable()->default(null);
            $table->timestamp('end_at')->nullable()->default(null);
            $table->string('daily_timeframe')->default('daily');
            $table->boolean('is_progressable')->default(0);
            $table->boolean('is_loop')->default(0);
            $table->boolean('is_streak')->default(0);
            $table->string('progress_display')->default('none');
            $table->integer('fee')->unsigned()->default(0);
            $table->integer('currency_id')->nullable()->unsigned();
        });

        Schema::create('daily_timers', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('user_id')->unsigned()->index();
            $table->integer('daily_id')->unsigned()->index();
            $table->timestamp('rolled_at')->nullable()->default(null);
            $table->integer('step')->unsigned()->default(1);
        });

        Schema::create('daily_rewards', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('daily_id')->unsigned()->default(0);
            $table->string('rewardable_type');
            $table->integer('rewardable_id')->unsigned();
            $table->integer('quantity')->unsigned();
            $table->integer('step')->unsigned()->default(1);

            $table->foreign('daily_id')->references('id')->on('daily');
        });

        Schema::create('daily_wheels', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('daily_id')->unsigned();
            $table->string('wheel_extension', 191)->nullable()->default(null);
            $table->string('background_extension', 191)->nullable()->default(null);
            $table->string('stopper_extension', 191)->nullable()->default(null);
            $table->integer('size')->unsigned()->default(500);
            $table->string('alignment')->default('center');
            $table->integer('segment_number')->unsigned()->default(1);
            $table->text('segment_style')->nullable()->default(null);
            $table->string('text_orientation')->nullable()->default('curved');
            $table->integer('text_fontsize')->nullable()->default(24);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists('daily_wheels');
        Schema::dropIfExists('daily_rewards');
        Schema::dropIfExists('daily_timers');
        Schema::dropIfExists('daily');
    }
};
