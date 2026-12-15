<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * Showcases extension (CH3RVB, Newt) 2.0.0.
     */
    public function up(): void {
        Schema::create('showcases', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('user_id')->unsigned()->index();
            $table->string('name');
            $table->boolean('has_image')->default(0);
            $table->text('description')->nullable()->default(null);
            $table->text('parsed_description')->nullable()->default(null);
            $table->integer('sort')->unsigned()->default(0);
            $table->boolean('is_active')->default(1);
        });

        Schema::create('showcase_stock', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->increments('id');
            $table->integer('showcase_id')->unsigned()->index();
            $table->integer('item_id')->unsigned();
            $table->string('data', 1024)->nullable();
            $table->integer('quantity')->default(0);
            $table->string('stock_type')->default('Item');
            $table->boolean('is_visible')->default(1);
        });

        // Item logs can now come from or go to a showcase
        DB::statement("ALTER TABLE items_log MODIFY COLUMN sender_type ENUM('User', 'Mustang', 'Showcase') NULL DEFAULT NULL");
        DB::statement("ALTER TABLE items_log MODIFY COLUMN recipient_type ENUM('User', 'Mustang', 'Showcase') NULL DEFAULT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        DB::table('items_log')->where('sender_type', 'Showcase')->update(['sender_type' => null]);
        DB::table('items_log')->where('recipient_type', 'Showcase')->update(['recipient_type' => null]);
        DB::statement("ALTER TABLE items_log MODIFY COLUMN sender_type ENUM('User', 'Mustang') NULL DEFAULT NULL");
        DB::statement("ALTER TABLE items_log MODIFY COLUMN recipient_type ENUM('User', 'Mustang') NULL DEFAULT NULL");
        Schema::dropIfExists('showcase_stock');
        Schema::dropIfExists('showcases');
    }
};
