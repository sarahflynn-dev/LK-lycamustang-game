<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::table('sales', function (Blueprint $table) {
            // user_id changes to whoever edited the post last, so the seller is kept separately
            $table->integer('seller_id')->unsigned()->nullable()->index();
            // Required for new posts and edits, but posts made before this don't have one
            $table->string('seller_link')->nullable();
            $table->string('payment_platform', 50)->nullable();
            $table->string('payment_tag')->nullable();
            $table->boolean('pm_seller')->default(false);
        });

        DB::table('sales')->update(['seller_id' => DB::raw('user_id')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down() {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['seller_id', 'seller_link', 'payment_platform', 'payment_tag', 'pm_seller']);
        });
    }
};
