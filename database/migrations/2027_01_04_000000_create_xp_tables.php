<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * XP and levels for mustangs and handlers, earned from gallery art.
     */
    public function up(): void {
        // The questions asked about a piece. Staff can rename them; what each one does is fixed.
        Schema::create('xp_fields', function (Blueprint $table) {
            $table->increments('id');
            $table->string('key', 50)->unique();
            $table->string('name', 100);
            // Per character: asked for each mustang and handler. Shared: asked once, and added to each of them.
            $table->boolean('is_shared')->default(0);
            $table->boolean('is_staff_only')->default(0);
            $table->unsignedInteger('sort')->default(0);
        });

        Schema::create('xp_options', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('xp_field_id')->index();
            $table->string('name', 100);
            $table->unsignedInteger('xp')->default(0);
            $table->unsignedInteger('sort')->default(0);
        });

        Schema::create('levels', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 100);
            // Total XP needed to reach the level
            $table->unsignedInteger('xp')->unique();
        });

        Schema::table('mustangs', function (Blueprint $table) {
            $table->unsignedInteger('xp')->default(0);
        });
        Schema::table('characters', function (Blueprint $table) {
            $table->unsignedInteger('xp')->default(0);
        });

        Schema::create('gallery_submission_handlers', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('gallery_submission_id')->index();
            $table->unsignedInteger('character_id')->index();
        });

        Schema::create('gallery_submission_xp', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('gallery_submission_id')->unique();
            // The choices made, with the names and XP they had at the time
            $table->text('data');
            $table->unsignedInteger('total')->default(0);
            $table->enum('status', ['Pending', 'Awarded', 'Denied'])->default('Pending')->index();
            $table->unsignedInteger('staff_id')->nullable()->default(null);
            $table->timestamps();
        });

        Schema::create('xp_logs', function (Blueprint $table) {
            $table->increments('id');
            $table->enum('character_type', ['mustang', 'handler']);
            $table->unsignedInteger('character_id');
            $table->unsignedInteger('gallery_submission_id')->nullable()->index();
            $table->unsignedInteger('xp');
            $table->unsignedInteger('staff_id')->nullable();
            $table->timestamps();
            $table->index(['character_type', 'character_id']);
        });

        $fields = [
            'depiction'  => ['Depiction', 0, 0, ['Partial' => 1, 'Headshot' => 3, 'Bust' => 5, 'Halfbody' => 8, 'Fullbody' => 14]],
            'coloring'   => ['Coloring', 0, 0, ['No Color' => 0, 'Base Color' => 3]],
            'finish'     => ['Finishing Level', 0, 0, ['Sketch' => 2, 'Cel-Shaded' => 3, 'Full Shading' => 6, 'Fully Rendered' => 10]],
            'background' => ['Background', 1, 0, ['No Background' => 0, 'Simple Background' => 5, 'Detailed Background' => 10]],
            'tack'       => ['Tack', 1, 0, ['No Tack' => 0, 'Bridle/Halter' => 3, 'Saddle' => 3, 'Full Tack' => 7]],
            'effort'     => ['Effort', 1, 1, ['None' => 0, 'Extra Effort' => 5, 'Exceptional Effort' => 10]],
        ];
        $sort = 0;
        foreach ($fields as $key => [$name, $shared, $staffOnly, $options]) {
            $id = DB::table('xp_fields')->insertGetId([
                'key' => $key, 'name' => $name, 'is_shared' => $shared, 'is_staff_only' => $staffOnly, 'sort' => $sort++,
            ]);
            $optionSort = 0;
            foreach ($options as $option => $xp) {
                DB::table('xp_options')->insert(['xp_field_id' => $id, 'name' => $option, 'xp' => $xp, 'sort' => $optionSort++]);
            }
        }
        DB::table('levels')->insert(['name' => 'Level 1', 'xp' => 0]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        foreach (['xp_logs', 'gallery_submission_xp', 'gallery_submission_handlers', 'levels', 'xp_options', 'xp_fields'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('mustangs', function (Blueprint $table) {
            $table->dropColumn('xp');
        });
        Schema::table('characters', function (Blueprint $table) {
            $table->dropColumn('xp');
        });
    }
};
