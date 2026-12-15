<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * Crafting System extension (Draginraptor, Uri, Newt) 1.0.0.
     */
    public function up(): void {
        Schema::create('recipes', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 191)->unique();
            $table->boolean('has_image')->default(0);
            $table->string('hash', 10)->nullable()->default(null);
            $table->boolean('needs_unlocking')->default(0);
            $table->boolean('is_visible')->default(1);
            $table->text('description')->nullable()->default(null);
            $table->text('parsed_description')->nullable()->default(null);
            // Rewards, as an asset array
            $table->text('output')->nullable()->default(null);
            $table->boolean('is_limited')->default(0);
        });

        Schema::create('recipe_ingredients', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('recipe_id')->index();
            $table->enum('ingredient_type', ['Item', 'MultiItem', 'Category', 'MultiCategory', 'Currency']);
            // A JSON list of item, category or currency ids
            $table->string('ingredient_data', 1024);
            $table->unsignedInteger('quantity');
        });

        Schema::create('recipe_limits', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('recipe_id')->index();
            $table->enum('limit_type', ['Item', 'Currency', 'Recipe']);
            $table->unsignedInteger('limit_id');
            $table->unsignedInteger('quantity')->default(1);
        });

        Schema::create('user_recipes', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('recipe_id')->index();
            $table->timestamps();

            $table->unique(['user_id', 'recipe_id']);
        });

        Schema::create('user_recipes_log', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('recipe_id')->index();
            $table->string('log', 500);
            $table->string('log_type');
            $table->string('data', 1024)->nullable()->default(null);
            $table->unsignedInteger('sender_id')->nullable()->default(null);
            $table->unsignedInteger('recipient_id')->nullable()->default(null)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists('user_recipes_log');
        Schema::dropIfExists('user_recipes');
        Schema::dropIfExists('recipe_limits');
        Schema::dropIfExists('recipe_ingredients');
        Schema::dropIfExists('recipes');
    }
};
