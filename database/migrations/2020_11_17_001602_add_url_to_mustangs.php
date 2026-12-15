<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddUrlToMustangs extends Migration {
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::table('mustangs', function (Blueprint $table) {
            // Create a column to house owner URL
            $table->string('owner_url')->nullable()->default(null)->index();
        });

        Schema::table('mustang_image_creators', function (Blueprint $table) {
            // Index the url column here as well since it's now doing heavier duty
            $table->index('url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down() {
        Schema::table('mustangs', function (Blueprint $table) {
            //
            $table->dropColumn('owner_url');
        });

        Schema::table('mustang_image_creators', function (Blueprint $table) {
            //
            $table->dropIndex(['url']);
        });
    }
}
