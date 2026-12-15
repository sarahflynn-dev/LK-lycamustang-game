<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddUrlToMustangLogs extends Migration {
    /**
     * Run the migrations.
     */
    public function up() {
        Schema::table('mustang_log', function (Blueprint $table) {
            //
            $table->string('sender_url')->nullable()->default(null);
            $table->string('recipient_url')->nullable()->default(null);
        });

        Schema::table('user_mustang_log', function (Blueprint $table) {
            //
            $table->string('sender_url')->nullable()->default(null);
            $table->string('recipient_url')->nullable()->default(null);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down() {
        Schema::table('mustang_log', function (Blueprint $table) {
            //
            $table->dropColumn('sender_url');
            $table->dropColumn('recipient_url');
        });

        Schema::table('user_mustang_log', function (Blueprint $table) {
            //
            $table->dropColumn('sender_url');
            $table->dropColumn('recipient_url');
        });
    }
}
