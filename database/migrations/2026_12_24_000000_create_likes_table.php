<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        // Likes extension (CH3RVB): one row per like, for mustangs and handlers alike
        Schema::create('likes', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id')->index();
            $table->string('likeable_type');
            $table->unsignedInteger('likeable_id');
            $table->timestamp('created_at')->nullable();

            $table->index(['likeable_type', 'likeable_id']);
        });

        Schema::table('user_settings', function (Blueprint $table) {
            $table->boolean('allow_likes')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists('likes');
        Schema::table('user_settings', function (Blueprint $table) {
            $table->dropColumn('allow_likes');
        });
    }
};
