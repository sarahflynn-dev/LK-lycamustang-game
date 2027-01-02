<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Breeding slots that have been offered or given to another user. A horse's other slots aren't stored, only counted.
     */
    public function up(): void {
        Schema::create('breeding_slots', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('mustang_id')->index();
            // Empty until another user first gets it
            $table->unsignedInteger('holder_id')->nullable()->index();

            // An offer that hasn't been answered
            $table->unsignedInteger('offered_by_id')->nullable()->index();
            $table->unsignedInteger('offered_to_id')->nullable()->index();
            $table->unsignedInteger('currency_id')->nullable();
            $table->unsignedInteger('price')->default(0);
            $table->unsignedInteger('trade_id')->nullable()->index();

            // The breeding it was used for
            $table->unsignedInteger('breeding_id')->nullable()->index();
            // When it was taken from the horse's slots for the month
            $table->timestamp('counted_at')->nullable();
            // When it went back to being an ordinary slot. It's kept for the trades it was in
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
        });

        Schema::table('user_settings', function (Blueprint $table) {
            $table->timestamp('breeding_slots_reset_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists('breeding_slots');
        Schema::table('user_settings', function (Blueprint $table) {
            $table->dropColumn('breeding_slots_reset_at');
        });
    }
};
