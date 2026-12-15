<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::create('site_backgrounds', function (Blueprint $table) {
            $table->increments('id');
            $table->string('image')->nullable()->default(null);
            $table->string('behavior', 20)->default('cover');
            $table->boolean('is_fixed')->default(1);
            $table->string('fill', 20)->default('none');
            $table->string('color_1', 7)->default('#ffefd6');
            $table->string('color_2', 7)->default('#b2501f');
            $table->unsignedSmallInteger('angle')->default(180);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down() {
        Schema::dropIfExists('site_backgrounds');
    }
};
