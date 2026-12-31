<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     * Each change made in the Geno Studio, which uses up one of a Geno's edits.
     */
    public function up() {
        Schema::create('geno_edits', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('mustang_id')->index();
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('item_id');
            $table->string('item_name');
            $table->text('old');
            $table->text('new');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down() {
        Schema::dropIfExists('geno_edits');
    }
};
