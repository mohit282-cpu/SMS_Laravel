<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('exams')) {
            return;
        }

        $indexes = collect(DB::select('SHOW INDEX FROM exams'))->pluck('Key_name')->unique()->values()->all();

        // Older MySQL/MariaDB deployments may have left exams_term_year_unique intact if the combined
        // 2026_10_24 migration failed key-length limits when adding unique(['name', 'year', 'term']).
        if (in_array('exams_term_year_unique', $indexes, true)) {
            Schema::table('exams', function (Blueprint $table) {
                $table->dropUnique('exams_term_year_unique');
            });
            $indexes = collect(DB::select('SHOW INDEX FROM exams'))->pluck('Key_name')->unique()->values()->all();
        }

        if (!in_array('exams_name_year_term_unique', $indexes, true)) {
            try {
                Schema::table('exams', function (Blueprint $table) {
                    $table->unique(['name', 'year', 'term'], 'exams_name_year_term_unique');
                });
            } catch (\Throwable $e) {
                // Fallback for shared hosting MySQL/InnoDB with 767-byte index key limit (utf8mb4)
                try {
                    DB::statement('CREATE UNIQUE INDEX exams_name_year_term_unique ON exams (name(100), year(40), term)');
                } catch (\Throwable $ignored) {
                }
            }
        }
    }

    public function down(): void
    {
        // Non-destructive index safety alignment
    }
};
