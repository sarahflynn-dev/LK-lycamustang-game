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
        // Art the owner links on the profile: a Gallery piece, or an image elsewhere with its artist
        Schema::table('mustang_profiles', function (Blueprint $table) {
            $table->string('custom_art_type', 10)->nullable();
            $table->unsignedInteger('custom_gallery_submission_id')->nullable();
            $table->string('custom_art_url', 500)->nullable();
            $table->string('custom_art_credit', 100)->nullable();
        });

        // The art approved through Registration. The base artwork stays the active image
        Schema::table('mustangs', function (Blueprint $table) {
            $table->unsignedInteger('registration_image_id')->nullable();
        });

        // What a registration asks for, and the fee taken when it was submitted
        Schema::table('design_updates', function (Blueprint $table) {
            $table->string('registered_name', 100)->nullable();
            $table->unsignedInteger('fee_currency_id')->nullable();
            $table->unsignedInteger('fee_amount')->nullable();
        });

        $currency = DB::table('currencies')->where('is_user_owned', 1)->orderBy('id')->value('id');
        foreach ([
            'registration_fee_first'    => [0, 'Fee for a mustang\'s first registration. 0 makes it free.'],
            'registration_fee_update'   => [0, 'Fee for each later registration, which changes the title or artwork. 0 makes it free.'],
            'registration_fee_currency' => [$currency ?? 0, 'ID of the currency registration fees are paid in.'],
        ] as $key => [$value, $description]) {
            if (!DB::table('site_settings')->where('key', $key)->exists()) {
                DB::table('site_settings')->insert(['key' => $key, 'value' => $value, 'description' => $description]);
            }
        }
        DB::table('site_settings')->where('key', 'is_design_updates_open')->update([
            'description' => '0: Registrations and Geno approvals cannot be submitted, 1: They can be submitted.',
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::table('mustang_profiles', function (Blueprint $table) {
            $table->dropColumn(['custom_art_type', 'custom_gallery_submission_id', 'custom_art_url', 'custom_art_credit']);
        });
        Schema::table('mustangs', function (Blueprint $table) {
            $table->dropColumn('registration_image_id');
        });
        Schema::table('design_updates', function (Blueprint $table) {
            $table->dropColumn(['registered_name', 'fee_currency_id', 'fee_amount']);
        });
        DB::table('site_settings')->whereIn('key', ['registration_fee_first', 'registration_fee_update', 'registration_fee_currency'])->delete();
    }
};
