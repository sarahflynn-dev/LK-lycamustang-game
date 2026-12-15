<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::create('character_categories', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->text('parsed_description')->nullable();
            $table->integer('sort')->unsigned()->default(0);
            $table->boolean('is_visible')->default(1);
        });

        Schema::create('characters', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('user_id')->unsigned()->index();
            $table->integer('character_category_id')->unsigned()->nullable()->index();
            $table->string('name', 100);
            $table->string('image_hash', 10)->nullable();
            $table->string('image_extension', 5)->nullable();
            $table->string('artist', 100)->nullable();
            $table->text('description')->nullable();
            $table->text('parsed_description')->nullable();
            $table->integer('sort')->unsigned()->default(0);
            $table->boolean('is_visible')->default(1);
            $table->timestamps();
        });

        // One row for each item being worn. The item itself stays in its owner's inventory.
        Schema::create('equipment', function (Blueprint $table) {
            $table->increments('id');
            $table->string('wearer_type', 20);
            $table->integer('wearer_id')->unsigned();
            $table->integer('user_item_id')->unsigned()->index();
            $table->integer('sort')->unsigned()->default(0);
            $table->timestamps();
            $table->index(['wearer_type', 'wearer_id']);
        });

        // Like trade_count: how many of the stack are in use, and so can't be sent elsewhere
        Schema::table('user_items', function (Blueprint $table) {
            $table->integer('equipped_count')->unsigned()->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down() {
        Schema::table('user_items', function (Blueprint $table) {
            $table->dropColumn('equipped_count');
        });
        Schema::dropIfExists('equipment');
        Schema::dropIfExists('characters');
        Schema::dropIfExists('character_categories');
    }
};
