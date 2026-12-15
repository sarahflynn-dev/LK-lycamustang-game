<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * Besides the new column, this fills in the breed's basic information, but only where staff haven't entered their own.
     */
    public function up() {
        foreach (['mustangs', 'sightings'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('anomaly', 50)->nullable();
            });
        }

        // Matches the rarities used by Sightings, so a caught mustang's rarity carries over to its Geno
        if (!DB::table('rarities')->exists()) {
            DB::table('rarities')->insert([
                ['name' => 'Common', 'sort' => 0, 'color' => '3e3632'],
                ['name' => 'Rare', 'sort' => 1, 'color' => 'b2501f'],
                ['name' => 'Exceptional', 'sort' => 2, 'color' => '8a5a00'],
            ]);
        }

        $description = '<p>A wild mustang breed with unusual hairy traits. A fairly large breed, 15.0hh up to 20.1hh, with an incredible adaptation that enables them to stay warm in a habitat with extreme weather changes.</p>';
        if (!DB::table('specieses')->exists()) {
            DB::table('specieses')->insert(['name' => 'Lyca Mustang', 'description' => $description, 'parsed_description' => $description]);
        } else {
            DB::table('specieses')->where('name', 'Lyca Mustang')->whereNull('description')->update(['description' => $description, 'parsed_description' => $description]);
        }

        $text = file_get_contents(resource_path('text/the-breed.html'));
        DB::table('site_pages')->where('key', 'the-breed')->where('text', 'like', '%This page has not been written yet.%')
            ->update(['text' => $text, 'parsed_text' => $text, 'updated_at' => now()]);
    }

    /**
     * Reverse the migrations.
     */
    public function down() {
        foreach (['mustangs', 'sightings'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn('anomaly');
            });
        }
    }
};
