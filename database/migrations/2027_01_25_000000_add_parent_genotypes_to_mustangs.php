<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Each Geno keeps its parents' genotypes, so the Geno Studio can tell what they could produce.
     */
    public function up(): void {
        Schema::table('mustangs', function (Blueprint $table) {
            // The sire's and dam's. Players don't see these
            $table->text('parent_genotypes')->nullable();
        });

        $genos = DB::table('mustangs')->where('mustangs.is_geno', 1)
            ->join('mustang_lineages', 'mustang_lineages.mustang_id', '=', 'mustangs.id')
            ->join('mustangs as sires', 'sires.id', '=', 'mustang_lineages.sire_id')
            ->join('mustangs as dams', 'dams.id', '=', 'mustang_lineages.dam_id')
            ->select('mustangs.id', 'sires.genotype as sire', 'dams.genotype as dam')->get();
        foreach ($genos as $geno) {
            DB::table('mustangs')->where('id', $geno->id)->update(['parent_genotypes' => json_encode(['sire' => $geno->sire, 'dam' => $geno->dam])]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::table('mustangs', function (Blueprint $table) {
            $table->dropColumn('parent_genotypes');
        });
    }
};
