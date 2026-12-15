<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Every table, parents first. They're dropped in reverse.
     */
    private const TABLES = [
        'story_sprite_sets', 'story_sprites', 'story_backgrounds', 'story_tracks', 'story_effects',
        'story_storylines', 'story_points', 'story_endings', 'story_ending_rewards', 'story_chapters', 'story_routes', 'story_episodes',
        'story_pages', 'story_page_sprites', 'story_page_effects', 'story_choices', 'story_exits',
        'story_playthroughs', 'story_steps', 'story_ending_claims', 'story_collections',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void {
        // LIBRARY
        Schema::create('story_sprite_sets', function (Blueprint $table) {
            $table->increments('id');
            // The set keeps working if its character is deleted.
            $table->unsignedInteger('character_id')->nullable()->index();
            $table->string('name', 100);
            $table->string('color', 7)->default('#b2501f');
            $table->timestamps();
        });
        Schema::create('story_sprites', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('sprite_set_id');
            $table->string('name', 50);
            $table->string('image_hash', 10);
            $table->string('image_extension', 5);
            $table->boolean('is_default')->default(0);
            $table->foreign('sprite_set_id')->references('id')->on('story_sprite_sets')->onDelete('cascade');
        });
        Schema::create('story_backgrounds', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 100);
            $table->string('credit', 191)->nullable();
            $table->string('image_hash', 10);
            $table->string('image_extension', 5);
            $table->timestamps();
        });
        Schema::create('story_tracks', function (Blueprint $table) {
            $table->increments('id');
            $table->string('type', 10)->default('music'); // music or sound
            $table->string('name', 100);
            $table->string('credit', 191)->nullable();
            $table->unsignedTinyInteger('volume')->default(70);
            $table->string('file_hash', 10);
            $table->string('file_extension', 5);
            $table->timestamps();
        });
        Schema::create('story_effects', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 50);
            $table->string('type', 20); // image, or a key from config/lorekeeper/story.php
            $table->string('motion', 10)->default('still'); // images only
            $table->string('color', 7)->default('#ffffff');
            $table->unsignedTinyInteger('amount')->default(50);
            $table->unsignedTinyInteger('speed')->default(50);
            $table->unsignedTinyInteger('opacity')->default(100);
            $table->string('image_hash', 10)->nullable();
            $table->string('image_extension', 5)->nullable();
        });

        // CONTENT
        Schema::create('story_storylines', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 100);
            $table->string('summary', 500)->nullable();
            $table->text('description')->nullable();
            $table->text('parsed_description')->nullable();
            $table->string('image_hash', 10)->nullable();
            $table->string('image_extension', 5)->nullable();
            $table->boolean('is_published')->default(0);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
        Schema::create('story_points', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('storyline_id');
            $table->string('name', 50);
            $table->integer('start')->default(0);
            $table->foreign('storyline_id')->references('id')->on('story_storylines')->onDelete('cascade');
        });
        Schema::create('story_endings', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('storyline_id');
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->string('image_hash', 10)->nullable();
            $table->string('image_extension', 5)->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->foreign('storyline_id')->references('id')->on('story_storylines')->onDelete('cascade');
        });
        Schema::create('story_ending_rewards', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('ending_id');
            $table->string('rewardable_type', 191);
            $table->unsignedInteger('rewardable_id');
            $table->unsignedInteger('quantity');
            $table->foreign('ending_id')->references('id')->on('story_endings')->onDelete('cascade');
        });
        Schema::create('story_chapters', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('storyline_id');
            $table->string('name', 100);
            $table->unsignedInteger('sort')->default(0);
            $table->foreign('storyline_id')->references('id')->on('story_storylines')->onDelete('cascade');
        });
        Schema::create('story_routes', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('chapter_id');
            $table->string('name', 100);
            $table->unsignedInteger('sort')->default(0);
            $table->foreign('chapter_id')->references('id')->on('story_chapters')->onDelete('cascade');
        });
        Schema::create('story_episodes', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('route_id');
            $table->string('name', 100);
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_published')->default(0);
            $table->foreign('route_id')->references('id')->on('story_routes')->onDelete('cascade');
        });
        Schema::create('story_pages', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('episode_id');
            $table->unsignedInteger('sort')->default(0);
            $table->unsignedInteger('background_id')->nullable();
            $table->string('speaker', 10)->nullable(); // left, center, right, or null for the narrator
            $table->text('text')->nullable();
            $table->string('music_action', 10)->nullable(); // begin, end, or null for no change
            $table->unsignedInteger('music_id')->nullable();
            $table->unsignedInteger('sound_id')->nullable();
            $table->string('collect_type', 20)->nullable(); // Item or Currency
            $table->unsignedInteger('collect_id')->nullable();
            $table->unsignedInteger('collect_quantity')->default(1);
            $table->boolean('collect_once')->default(0);
            $table->foreign('episode_id')->references('id')->on('story_episodes')->onDelete('cascade');
            $table->foreign('background_id')->references('id')->on('story_backgrounds');
            $table->foreign('music_id')->references('id')->on('story_tracks');
            $table->foreign('sound_id')->references('id')->on('story_tracks');
        });
        Schema::create('story_page_sprites', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('page_id');
            $table->string('position', 10);
            $table->unsignedInteger('sprite_id');
            $table->string('animation', 20)->nullable();
            $table->boolean('is_flipped')->default(0);
            $table->unique(['page_id', 'position']);
            $table->foreign('page_id')->references('id')->on('story_pages')->onDelete('cascade');
            $table->foreign('sprite_id')->references('id')->on('story_sprites');
        });
        Schema::create('story_page_effects', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('page_id');
            $table->unsignedInteger('effect_id');
            $table->boolean('is_on')->default(1);
            $table->unique(['page_id', 'effect_id']);
            $table->foreign('page_id')->references('id')->on('story_pages')->onDelete('cascade');
            $table->foreign('effect_id')->references('id')->on('story_effects');
        });
        Schema::create('story_choices', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('page_id');
            $table->unsignedInteger('sort')->default(0);
            $table->string('text', 200);
            $table->string('target_type', 10)->default('next'); // next, page, episode, route or ending
            $table->unsignedInteger('target_id')->nullable();
            $table->text('points')->nullable(); // point ID => amount added
            $table->string('give_type', 20)->nullable();
            $table->unsignedInteger('give_id')->nullable();
            $table->unsignedInteger('give_quantity')->default(1);
            $table->unsignedInteger('require_point_id')->nullable();
            $table->string('require_operator', 2)->nullable();
            $table->integer('require_value')->nullable();
            $table->foreign('page_id')->references('id')->on('story_pages')->onDelete('cascade');
        });
        // Where a route leads once its last episode ends. The first rule that fits is used.
        Schema::create('story_exits', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('route_id');
            $table->unsignedInteger('sort')->default(0);
            $table->unsignedInteger('point_id')->nullable(); // null always fits
            $table->string('operator', 2)->nullable();
            $table->integer('value')->nullable();
            $table->string('target_type', 10); // route or ending
            $table->unsignedInteger('target_id');
            $table->foreign('route_id')->references('id')->on('story_routes')->onDelete('cascade');
        });

        // PLAYERS
        Schema::create('story_playthroughs', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('storyline_id');
            $table->string('status', 10)->default('active'); // active or completed
            // Goes up with every move, so a repeated or out of date click is ignored.
            $table->unsignedInteger('version')->default(0);
            $table->unsignedInteger('page_id')->nullable()->index();
            // Set instead of the page while the next part of the story isn't out yet.
            $table->string('waiting_type', 20)->nullable();
            $table->unsignedInteger('waiting_id')->nullable();
            $table->unsignedInteger('music_id')->nullable();
            $table->text('effects')->nullable();
            $table->text('points')->nullable();
            $table->unsignedInteger('ending_id')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'storyline_id', 'status']);
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('storyline_id')->references('id')->on('story_storylines');
        });
        // What the player has read. Copied here, so later edits and deletions don't change it.
        Schema::create('story_steps', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('playthrough_id');
            $table->unsignedInteger('page_id')->index();
            $table->string('speaker', 100)->nullable();
            $table->string('color', 7)->nullable();
            $table->text('text')->nullable();
            $table->string('action', 300)->nullable();
            $table->boolean('is_collected')->default(0);
            $table->foreign('playthrough_id')->references('id')->on('story_playthroughs')->onDelete('cascade');
        });
        Schema::create('story_ending_claims', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('ending_id');
            $table->unsignedInteger('playthrough_id')->nullable();
            $table->text('rewards')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->unique(['user_id', 'ending_id']);
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('ending_id')->references('id')->on('story_endings');
        });
        // Remembers "Once per player" pages
        Schema::create('story_collections', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('page_id');
            $table->unique(['user_id', 'page_id']);
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('page_id')->references('id')->on('story_pages')->onDelete('cascade');
        });

        // Players who own an item from these categories can't collect another in a story.
        Schema::table('item_categories', function (Blueprint $table) {
            $table->boolean('is_story_mode')->default(0);
        });
        if (!DB::table('item_categories')->where('name', 'Story Mode')->update(['is_story_mode' => 1])) {
            DB::table('item_categories')->insert(['name' => 'Story Mode', 'sort' => 0, 'has_image' => 0, 'is_visible' => 1, 'is_story_mode' => 1]);
        }

        foreach (config('lorekeeper.story.effects') as $type => $effect) {
            DB::table('story_effects')->insert(['type' => $type, 'name' => $effect['name'], 'color' => $effect['color']]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::table('item_categories', function (Blueprint $table) {
            $table->dropColumn('is_story_mode');
        });
        foreach (array_reverse(self::TABLES) as $table) {
            Schema::dropIfExists($table);
        }
    }
};
