<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * Claims are never deleted, and each gallery piece can only ever be used for one,
     * so the sighting has no foreign key: the claim (and the piece's use) outlives it.
     */
    public function up() {
        Schema::create('sighting_claims', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sighting_id')->unsigned()->nullable()->index();
            $table->string('sighting_name', 100);
            $table->integer('user_id')->unsigned()->index();
            $table->integer('gallery_submission_id')->unsigned()->unique();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->integer('staff_id')->unsigned()->nullable();
            $table->text('staff_comments')->nullable();
            $table->timestamps();
        });

        if (!DB::table('site_settings')->where('key', 'sighting_gallery_id')->exists()) {
            DB::table('site_settings')->insert([
                'key'         => 'sighting_gallery_id',
                'value'       => 0,
                'description' => 'The gallery whose pieces users link to claim a caught sighting. 0: none chosen, so sightings can\'t be claimed. Set it on Admin > Sightings.',
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down() {
        Schema::dropIfExists('sighting_claims');
        DB::table('site_settings')->where('key', 'sighting_gallery_id')->delete();
    }
};
