<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * World Expansion (Lorekeeper extension, consolidated for a fresh install).
     */
    public function up(): void {
        // Shared columns for every category/type table and every entry table.
        $page = function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('summary', 300)->nullable()->default(null);
            $table->text('description')->nullable()->default(null);
            $table->text('parsed_description')->nullable()->default(null);
            $table->string('image_extension', 191)->nullable()->default(null);
            $table->string('thumb_extension', 191)->nullable()->default(null);
            $table->integer('sort')->unsigned()->default(0);
        };

        foreach (['location_types', 'faction_types'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($page) {
                $page($table);
                $table->string('names');
                $table->timestamps();
                $table->softDeletes();
            });
        }
        foreach (['fauna_categories', 'flora_categories', 'event_categories', 'figure_categories', 'concept_categories'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($page) {
                $page($table);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // Locations and factions: nested, with a type, and can be a home / faction for users, mustangs and handlers.
        foreach (['locations' => ['location_types', 'home'], 'factions' => ['faction_types', 'faction']] as $name => [$types, $kind]) {
            Schema::create($name, function (Blueprint $table) use ($page, $types, $kind) {
                $page($table);
                $table->integer('parent_id')->unsigned()->nullable()->default(null)->index();
                $table->integer('type_id')->unsigned()->nullable();
                $table->foreign('type_id')->references('id')->on($types)->nullOnDelete();
                $table->integer('display_style')->unsigned()->default(0);
                $table->boolean('is_active')->default(1);
                $table->boolean($kind == 'home' ? 'is_character_home' : 'is_character_faction')->default(0);
                $table->boolean($kind == 'home' ? 'is_user_home' : 'is_user_faction')->default(0);
                $table->boolean($kind == 'home' ? 'is_handler_home' : 'is_handler_faction')->default(0);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        foreach (['faunas' => 'fauna_categories', 'floras' => 'flora_categories', 'events' => 'event_categories', 'figures' => 'figure_categories', 'concepts' => 'concept_categories'] as $name => $categories) {
            Schema::create($name, function (Blueprint $table) use ($page, $name, $categories) {
                $page($table);
                $table->integer('category_id')->unsigned()->nullable()->default(null);
                $table->foreign('category_id')->references('id')->on($categories)->nullOnDelete();
                $table->boolean('is_active')->default(1);
                if (in_array($name, ['faunas', 'floras'])) {
                    $table->string('scientific_name')->nullable();
                }
                if ($name == 'events') {
                    $table->dateTime('occur_start')->nullable()->default(null);
                    $table->dateTime('occur_end')->nullable()->default(null);
                }
                if ($name == 'figures') {
                    $table->dateTime('birth_date')->nullable()->default(null);
                    $table->dateTime('death_date')->nullable()->default(null);
                    $table->integer('faction_id')->unsigned()->nullable()->default(null)->index();
                }
                $table->timestamps();
                $table->softDeletes();
            });
        }

        Schema::create('faction_ranks', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('faction_id')->unsigned()->index();
            $table->string('name');
            $table->text('description')->nullable()->default(null);
            $table->integer('sort')->default(0);
            $table->boolean('is_open')->default(1);
            $table->integer('amount')->nullable()->default(null);
            $table->integer('breakpoint')->nullable()->default(null);
        });
        Schema::create('faction_rank_members', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('faction_id')->unsigned()->index();
            $table->integer('rank_id')->unsigned()->index();
            $table->string('member_type');
            $table->integer('member_id')->unsigned();
            $table->index(['member_type', 'member_id']);
        });

        Schema::create('world_attachments', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('attacher_id')->unsigned()->index();
            $table->string('attacher_type');
            $table->integer('attachment_id')->unsigned()->index();
            $table->string('attachment_type');
            $table->text('data')->nullable()->default(null);
        });

        Schema::create('glossary', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->text('description')->nullable()->default(null);
            $table->text('parsed_description')->nullable()->default(null);
            $table->integer('link_id')->unsigned()->nullable();
            $table->string('link_type')->nullable();
            $table->boolean('is_active')->default(0);
            $table->timestamps();
        });

        Schema::table('galleries', function (Blueprint $table) {
            $table->boolean('location_selection')->default(0);
        });
        Schema::table('gallery_submissions', function (Blueprint $table) {
            $table->integer('location_id')->unsigned()->nullable()->default(null)->index();
        });

        // Home and faction for users, mustangs and handlers (characters table).
        foreach (['users', 'mustangs', 'characters'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->integer('home_id')->unsigned()->nullable()->default(null);
                $table->foreign('home_id')->references('id')->on('locations')->nullOnDelete();
                $table->dateTime('home_changed')->nullable()->default(null);
                $table->integer('faction_id')->unsigned()->nullable()->default(null);
                $table->foreign('faction_id')->references('id')->on('factions')->nullOnDelete();
                $table->dateTime('faction_changed')->nullable()->default(null);
            });
        }
    }

    public function down(): void {
        foreach (['users', 'mustangs', 'characters'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropForeign(['home_id']);
                $table->dropForeign(['faction_id']);
                $table->dropColumn(['home_id', 'home_changed', 'faction_id', 'faction_changed']);
            });
        }
        Schema::table('gallery_submissions', function (Blueprint $table) {
            $table->dropColumn('location_id');
        });
        Schema::table('galleries', function (Blueprint $table) {
            $table->dropColumn('location_selection');
        });
        foreach (['glossary', 'world_attachments', 'faction_rank_members', 'faction_ranks', 'concepts', 'figures', 'events', 'floras', 'faunas', 'factions', 'locations',
            'concept_categories', 'figure_categories', 'event_categories', 'flora_categories', 'fauna_categories', 'faction_types', 'location_types'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
