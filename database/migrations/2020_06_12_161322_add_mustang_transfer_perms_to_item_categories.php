<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMustangTransferPermsToItemCategories extends Migration {
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::table('item_categories', function (Blueprint $table) {
            // Set whether an item category can be owned by mustangs.
            $table->boolean('is_mustang_owned')->default(0);

            // Limit for number of items of a category mustangs are allowed to hold without an admin manually adding them.
            $table->integer('mustang_limit')->unsigned()->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down() {
        Schema::table('item_categories', function (Blueprint $table) {
            $table->dropColumn('is_mustang_owned');
            $table->dropColumn('mustang_limit');
        });
    }
}
