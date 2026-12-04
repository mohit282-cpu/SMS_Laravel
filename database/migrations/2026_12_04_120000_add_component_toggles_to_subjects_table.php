<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add independent Theory / Practical toggles and optional Internal/Final split toggle per subject.
     */
    public function up(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            if (! Schema::hasColumn('subjects', 'has_theory')) {
                $table->boolean('has_theory')->default(true)->after('has_practical');
            }
            if (! Schema::hasColumn('subjects', 'use_internal_final')) {
                $table->boolean('use_internal_final')->nullable()->default(null)->after('has_theory');
            }
        });

        // Preserve existing subjects cleanly: keep has_theory=true where theory_max > 0,
        // and default pre-existing subjects to simple Theory/Practical entry (without forced I/F split)
        // so admins/teachers can enable or disable Internal/Final split per subject explicitly.
        DB::table('subjects')->whereNull('use_internal_final')->orderBy('id')->chunkById(100, function ($subjects) {
            foreach ($subjects as $subject) {
                $hasTheory = ((float) ($subject->theory_max ?? 0)) > 0 || ! ((bool) ($subject->has_practical ?? false));
                $hasPractical = (bool) ($subject->has_practical ?? false);
                $theoryMax = $hasTheory ? (float) ($subject->theory_max ?? 100) : 0.0;
                $theoryPass = $hasTheory ? (float) ($subject->theory_pass ?? 0) : 0.0;
                $practicalMax = $hasPractical ? (float) ($subject->practical_max ?? 0) : 0.0;
                $practicalPass = $hasPractical ? (float) ($subject->practical_pass ?? 0) : 0.0;

                DB::table('subjects')->where('id', $subject->id)->update([
                    'has_theory' => $hasTheory,
                    'use_internal_final' => false,
                    'total_max' => round($theoryMax + $practicalMax, 2),
                    'total_pass' => round($theoryPass + $practicalPass, 2),
                ]);
            }
        });
    }

    /**
     * Reverse the migrations cleanly.
     */
    public function down(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            $cols = array_values(array_filter([
                Schema::hasColumn('subjects', 'use_internal_final') ? 'use_internal_final' : null,
                Schema::hasColumn('subjects', 'has_theory') ? 'has_theory' : null,
            ]));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
