<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        // Only replaces the short text the trait was added with, never text that staff have written
        $text = '<p>Genotype: Pr_</p><p>'.e(config('lorekeeper.genetics.guide')['Mutations']['Primal'][1]).'</p>';
        DB::table('features')->where('name', 'Primal')
            ->where('description', '<p>Genotype: Pr_</p><p>Shares a locus with Dun.</p>')
            ->update(['description' => $text, 'parsed_description' => $text]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        // The text may have been edited since, so it's left alone
    }
};
