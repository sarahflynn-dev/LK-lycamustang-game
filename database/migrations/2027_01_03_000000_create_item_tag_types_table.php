<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * Staff's changes to how each kind of item tag looks. A tag without a row here
     * uses its defaults from config/lorekeeper/item_tags.php.
     */
    public function up() {
        Schema::create('item_tag_types', function (Blueprint $table) {
            $table->increments('id');
            $table->string('tag', 191)->unique();
            $table->string('name', 50);
            $table->string('text_color', 7);
            $table->string('background_color', 7);
            $table->string('icon', 100)->nullable();
            $table->boolean('show_on_items')->default(1);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down() {
        Schema::dropIfExists('item_tag_types');
    }
};
