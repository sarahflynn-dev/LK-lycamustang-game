<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up() {
        // Everything is checked and saved first, because changes to tables can't be rolled back
        $rarities = DB::table('rarities')->pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [strtolower($name) => $id]);
        $words = DB::table('sightings')->distinct()->pluck('rarity');
        $missing = $words->reject(fn ($word) => isset($rarities[strtolower($word)]));
        if ($missing->isNotEmpty()) {
            throw new Exception('Some sightings have a rarity that isn\'t on the Rarities page: '.$missing->implode(', ').'. Add it there, then run this again. Nothing was changed.');
        }

        $backup = ['restrictions' => DB::table('mustang_lineage_restrictions')->where('type', 'rarity')->get(['type', 'type_id', 'level'])->all()];
        foreach (self::TABLES as $table) {
            $backup[$table] = DB::table($table)->whereNotNull('rarity_id')->pluck('rarity_id', 'id')->all();
        }
        if (File::put($this->backupPath(), json_encode($backup)) === false) {
            throw new Exception('The mustangs\' rarities couldn\'t be saved to '.$this->backupPath().'. Nothing was changed.');
        }

        // How many choices in a row it takes to catch a mustang of each rarity
        Schema::table('rarities', function (Blueprint $table) {
            $table->unsignedTinyInteger('sighting_choices')->default(1);
        });
        foreach (['Rare' => 2, 'Exceptional' => 3] as $name => $choices) {
            DB::table('rarities')->where('name', $name)->update(['sighting_choices' => $choices]);
        }

        Schema::table('sightings', function (Blueprint $table) {
            $table->unsignedInteger('rarity_id')->nullable()->after('name');
        });
        foreach ($words as $word) {
            DB::table('sightings')->where('rarity', $word)->update(['rarity_id' => $rarities[strtolower($word)]]);
        }
        Schema::table('sightings', function (Blueprint $table) {
            $table->dropColumn('rarity');
            $table->foreign('rarity_id')->references('id')->on('rarities');
        });

        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('rarity_id');
            });
        }
        DB::table('mustang_lineage_restrictions')->where('type', 'rarity')->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down() {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->unsignedInteger('rarity_id')->nullable();
            });
        }

        Schema::table('sightings', function (Blueprint $table) {
            $table->string('rarity', 20)->default('common')->after('name');
        });
        foreach (DB::table('rarities')->pluck('name', 'id') as $id => $name) {
            DB::table('sightings')->where('rarity_id', $id)->update(['rarity' => substr(strtolower($name), 0, 20)]);
        }
        Schema::table('sightings', function (Blueprint $table) {
            $table->dropForeign(['rarity_id']);
            $table->dropColumn('rarity_id');
        });
        Schema::table('rarities', function (Blueprint $table) {
            $table->dropColumn('sighting_choices');
        });

        $backup = File::exists($this->backupPath()) ? json_decode(File::get($this->backupPath()), true) : [];
        foreach (self::TABLES as $table) {
            foreach ($backup[$table] ?? [] as $id => $rarityId) {
                DB::table($table)->where('id', $id)->update(['rarity_id' => $rarityId]);
            }
        }
        foreach ($backup['restrictions'] ?? [] as $restriction) {
            DB::table('mustang_lineage_restrictions')->insert($restriction);
        }
    }

    /**
     * Gets where the mustangs' old rarities are saved, for undoing this.
     */
    private function backupPath() {
        return storage_path('app/mustang-rarities-backup.json');
    }

    /**
     * The tables that no longer have a rarity.
     */
    private const TABLES = ['mustangs', 'mustang_images', 'design_updates'];
};
