<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::table('missions', function (Blueprint $table) {
            // The category the mission places characters in, if any, and how many each entry can place
            $table->unsignedInteger('character_category_id')->nullable();
            $table->unsignedInteger('character_category_limit')->default(1);
        });

        Schema::create('submission_characters', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('submission_id')->index();
            $table->unsignedInteger('character_id')->index();
            // Copied from the mission, so that editing it doesn't change what was already entered for
            $table->unsignedInteger('character_category_id')->index();
            $table->boolean('is_awarded')->default(0);
        });

        // Only updates the rules if staff haven't edited them
        $page = DB::table('site_pages')->where('key', 'character-rules')->first();
        if ($page && md5(str_replace("\r\n", "\n", $page->text)) === 'a5a6b0af7a10d2fe645a113c7101e614') {
            $text = file_get_contents(resource_path('text/character-rules.html'));
            DB::table('site_pages')->where('id', $page->id)->update(['text' => $text, 'parsed_text' => $text, 'updated_at' => now()]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists('submission_characters');
        Schema::table('missions', function (Blueprint $table) {
            $table->dropColumn(['character_category_id', 'character_category_limit']);
        });
    }
};
