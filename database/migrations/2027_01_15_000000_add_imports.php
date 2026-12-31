<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up() {
        foreach (self::SETTINGS as $key => $description) {
            DB::table('site_settings')->insertOrIgnore([
                'key'         => $key,
                // Custom imports go up to Rare, as the Facilities page says
                'value'       => $key == 'import_rarity_id' ? (int) DB::table('rarities')->where('name', 'Rare')->value('id') : 0,
                'description' => $description,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down() {
        DB::table('site_settings')->whereIn('key', array_keys(self::SETTINGS))->delete();
    }
    private const SETTINGS = [
        'certificate_item_id' => 'ID of the item that players spend on imports. 0 closes imports. Chosen in Admin > Data > Facilities.',
        'import_rarity_id'    => 'ID of the rarest base coat a custom import can have. 0 is any. Chosen in Admin > Data > Facilities.',
        'import_preset_id'    => 'ID of the Random Geno that random imports draw from. 0 uses the custom import limits. Chosen in Admin > Data > Facilities.',
    ];
};
