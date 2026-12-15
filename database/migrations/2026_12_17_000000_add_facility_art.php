<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Opening a Facility needs a name and a piece of art from the gallery staff choose.
     */
    public function up(): void {
        Schema::table('user_settings', function (Blueprint $table) {
            $table->string('facility_name', 50)->nullable();
            $table->unsignedInteger('facility_submission_id')->nullable()->index();
            $table->timestamp('facility_opened_at')->nullable();
        });

        if (!DB::table('site_settings')->where('key', 'facility_gallery_id')->exists()) {
            DB::table('site_settings')->insert([
                'key'         => 'facility_gallery_id',
                'value'       => 0,
                'description' => 'The gallery whose pieces users link to open a Facility. 0: none chosen, so Facilities can\'t be opened. Set it on Data > Facilities.',
            ]);
        }
    }

    public function down(): void {
        Schema::table('user_settings', function (Blueprint $table) {
            $table->dropColumn(['facility_name', 'facility_submission_id', 'facility_opened_at']);
        });
        DB::table('site_settings')->where('key', 'facility_gallery_id')->delete();
    }
};
