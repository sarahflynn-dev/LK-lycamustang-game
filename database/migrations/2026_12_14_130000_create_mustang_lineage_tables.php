<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::create('mustang_lineages', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('mustang_id')->unique();
            foreach ([
                'sire', 'dam',
                'sire_sire', 'sire_dam', 'dam_sire', 'dam_dam',
                'sire_sire_sire', 'sire_sire_dam', 'sire_dam_sire', 'sire_dam_dam',
                'dam_sire_sire', 'dam_sire_dam', 'dam_dam_sire', 'dam_dam_dam',
            ] as $ancestor) {
                $table->unsignedInteger($ancestor.'_id')->nullable()->index();
                $table->string($ancestor.'_name', 191)->nullable();
            }
            $table->timestamps();
        });

        Schema::create('mustang_lineage_restrictions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('type', 20);
            $table->unsignedInteger('type_id');
            $table->unsignedTinyInteger('level');
            $table->timestamps();
            $table->unique(['type', 'type_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists('mustang_lineage_restrictions');
        Schema::dropIfExists('mustang_lineages');
    }
};
