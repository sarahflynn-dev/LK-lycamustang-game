<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::create('prerequisites', function (Blueprint $table) {
            $table->increments('id');
            // What is locked: a Mission or a Storyline
            $table->string('object_type', 20);
            $table->integer('object_id')->unsigned();
            // What unlocks it: a Role, Storyline, Mission or Item
            $table->string('requirement_type', 20);
            $table->integer('requirement_id')->unsigned();
            $table->integer('quantity')->unsigned()->default(1);

            $table->unique(['object_type', 'object_id', 'requirement_type', 'requirement_id'], 'prerequisites_unique');
            $table->index(['requirement_type', 'requirement_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists('prerequisites');
    }
};
