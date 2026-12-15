<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * Character Creator extension (Cylunny) 1.0.0, for Characters (Handlers).
     */
    public function up(): void {
        Schema::create('character_creators', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->string('name');
            $table->text('description')->nullable()->default(null);
            $table->text('parsed_description')->nullable()->default(null);
            $table->integer('cost')->unsigned()->default(0);
            $table->integer('item_id')->unsigned()->nullable();
            $table->integer('currency_id')->unsigned()->nullable();
            $table->boolean('is_visible')->default(0);
            $table->boolean('allow_character_creation')->default(1);
            $table->string('artist_credit', 100)->nullable()->default(null);
            $table->string('image_hash', 20)->nullable()->default(null);
            $table->string('image_extension', 5)->nullable()->default(null);
            $table->integer('sort')->unsigned()->default(0);
            $table->timestamps();
        });

        Schema::create('character_creator_layer_group', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('character_creator_id')->unsigned()->index();
            $table->string('name');
            $table->text('description')->nullable()->default(null);
            $table->text('parsed_description')->nullable()->default(null);
            $table->integer('sort')->unsigned()->default(0);
            $table->boolean('is_mandatory')->default(0);
        });

        Schema::create('character_creator_layer_option', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('layer_group_id')->unsigned()->index();
            $table->string('name');
            $table->text('description')->nullable()->default(null);
            $table->text('parsed_description')->nullable()->default(null);
            $table->integer('sort')->unsigned()->default(0);
        });

        Schema::create('character_creator_layer', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('layer_option_id')->unsigned()->index();
            $table->string('name');
            $table->string('type', 10); // lines, color or detail
            $table->integer('sort')->unsigned()->default(0);
            $table->string('image_hash', 20)->nullable()->default(null);
            $table->string('image_extension', 5)->nullable()->default(null);
        });

        // Finished pictures members have made, so they can use them on their characters
        Schema::create('character_creator_results', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('user_id')->unsigned()->index();
            $table->integer('character_creator_id')->unsigned()->nullable();
            $table->string('hash', 20);
            $table->timestamp('created_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists('character_creator_results');
        Schema::dropIfExists('character_creator_layer');
        Schema::dropIfExists('character_creator_layer_option');
        Schema::dropIfExists('character_creator_layer_group');
        Schema::dropIfExists('character_creators');
    }
};
