<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        // The History page (world/info) can't be opened unless this page exists
        $page = config('lorekeeper.text_pages.world');
        $text = ['text' => $page['text'], 'parsed_text' => $page['text'], 'updated_at' => now()];

        if (!DB::table('site_pages')->where('key', 'world')->exists()) {
            DB::table('site_pages')->insert($text + ['key' => 'world', 'title' => $page['title'], 'created_at' => now()]);

            return;
        }

        // Only replaces the sentence the page came with, never text that staff have written
        DB::table('site_pages')->where('key', 'world')
            ->where('text', '<p>This is the world information page. Staff can edit it from the admin panel, under Pages.</p>')
            ->update($text);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        // The page may have been edited since, so it's left alone
    }
};
