<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        // Art that staff approve before something opens: a Facility, or the next part of a story
        Schema::create('art_requests', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('user_id')->unsigned()->index();
            $table->string('type', 20);
            // The story page asking for art. Null for a Facility
            $table->integer('target_id')->unsigned()->nullable();
            $table->integer('gallery_submission_id')->unsigned()->index();
            $table->text('data')->nullable();
            $table->enum('status', ['Pending', 'Approved', 'Rejected'])->default('Pending')->index();
            $table->integer('staff_id')->unsigned()->nullable();
            $table->text('staff_comments')->nullable();
            $table->timestamps();
            $table->index(['type', 'target_id']);
        });

        // How each staff member hears about new approvals
        Schema::create('staff_alerts', function (Blueprint $table) {
            $table->integer('user_id')->unsigned()->primary();
            $table->string('email', 191)->nullable();
            $table->boolean('is_phone')->default(0);
            $table->string('phone_topic', 64);
            // The kinds of approval to hear about; null for all of them
            $table->text('kinds')->nullable();
            // What was already waiting when last checked, so only new arrivals are sent
            $table->mediumText('seen')->nullable();
            $table->string('last_error', 255)->nullable();
            $table->timestamp('retry_at')->nullable();
            $table->timestamps();
        });

        Schema::table('submissions', function (Blueprint $table) {
            $table->integer('gallery_submission_id')->unsigned()->nullable()->index();
        });

        Schema::table('sightings', function (Blueprint $table) {
            $table->timestamp('claim_by')->nullable();
            $table->timestamp('warned_at')->nullable();
        });
        // Mustangs that are already caught get the full time from now
        DB::table('sightings')->where('status', 'caught')->update(['claim_by' => now()->addDays(7)]);

        // Art shows in the gallery at once. Staff approve its rewards afterwards
        DB::table('site_settings')->where('key', 'gallery_submissions_require_approval')->update(['value' => 0]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        DB::table('site_settings')->where('key', 'gallery_submissions_require_approval')->update(['value' => 1]);
        Schema::table('sightings', function (Blueprint $table) {
            $table->dropColumn(['claim_by', 'warned_at']);
        });
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropColumn('gallery_submission_id');
        });
        Schema::dropIfExists('staff_alerts');
        Schema::dropIfExists('art_requests');
    }
};
