<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * The bases on the Downloads page (info/downloads), each with a preview and any number of files.
     */
    public function up(): void {
        Schema::create('downloads', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 100);
            $table->string('section', 100)->nullable()->default(null);
            $table->text('description')->nullable()->default(null);
            $table->string('artist', 100)->nullable()->default(null);
            $table->string('preview', 50)->nullable()->default(null);
            $table->boolean('is_visible')->default(0);
            // The highest is shown first
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('download_files', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('download_id')->index();
            $table->string('label', 50)->nullable()->default(null);
            // The name the file was uploaded with, and the one it's stored under
            $table->string('name', 200);
            $table->string('stored_name', 50);
            $table->string('extension', 10);
            $table->unsignedBigInteger('size');
            $table->unsignedInteger('download_count')->default(0);
            $table->timestamps();
        });

        // The page itself, unless there already is one
        if (!DB::table('site_pages')->where('key', 'downloads')->exists()) {
            $text = config('lorekeeper.text_pages.downloads.text', '<p>Download official bases to use for your Lyca Mustang art.</p>');
            DB::table('site_pages')->insert([
                'key'         => 'downloads',
                'title'       => config('lorekeeper.text_pages.downloads.title', 'Downloads'),
                'text'        => $text,
                'parsed_text' => $text,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }

        // Drafts to start from, which only staff can see
        $drafts = [
            ['Standard Mustang Base', 'Mustangs', 'Lineart of a standard build mustang.'],
            ['Heavy Mustang Base', 'Mustangs', 'Lineart of a heavy build mustang.'],
            ['Handler Base', 'Handlers', 'Lineart of a Handler.'],
        ];
        foreach ($drafts as $i => [$name, $section, $description]) {
            DB::table('downloads')->insert([
                'name'        => $name,
                'section'     => $section,
                'description' => $description,
                'sort'        => count($drafts) - 1 - $i,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations. The page is kept, as it may have been edited.
     */
    public function down(): void {
        Schema::dropIfExists('download_files');
        Schema::dropIfExists('downloads');
    }
};
