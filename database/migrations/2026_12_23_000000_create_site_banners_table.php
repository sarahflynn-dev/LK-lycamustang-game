<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up() {
        // Banner images behind the dashboard headers: home, admin, and a default for the rest
        Schema::create('site_banners', function (Blueprint $table) {
            $table->increments('id');
            $table->string('key', 20)->unique();
            $table->string('image')->nullable()->default(null);
            $table->string('position', 10)->default('center');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down() {
        Schema::dropIfExists('site_banners');
    }
};
