<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add Internal (I) and Final (F) mark breakdown columns for Theory and Practical
     * on subjects and marks while preserving existing aggregate columns.
     */
    public function up(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            if (! Schema::hasColumn('subjects', 'theory_internal_max')) {
                $table->decimal('theory_internal_max', 6, 2)->default(20.00)->after('has_practical');
            }
            if (! Schema::hasColumn('subjects', 'theory_internal_pass')) {
                $table->decimal('theory_internal_pass', 6, 2)->default(8.00)->after('theory_internal_max');
            }
            if (! Schema::hasColumn('subjects', 'theory_final_max')) {
                $table->decimal('theory_final_max', 6, 2)->default(80.00)->after('theory_internal_pass');
            }
            if (! Schema::hasColumn('subjects', 'theory_final_pass')) {
                $table->decimal('theory_final_pass', 6, 2)->default(32.00)->after('theory_final_max');
            }
            if (! Schema::hasColumn('subjects', 'practical_internal_max')) {
                $table->decimal('practical_internal_max', 6, 2)->default(30.00)->after('theory_final_pass');
            }
            if (! Schema::hasColumn('subjects', 'practical_internal_pass')) {
                $table->decimal('practical_internal_pass', 6, 2)->default(15.00)->after('practical_internal_max');
            }
            if (! Schema::hasColumn('subjects', 'practical_final_max')) {
                $table->decimal('practical_final_max', 6, 2)->default(20.00)->after('practical_internal_pass');
            }
            if (! Schema::hasColumn('subjects', 'practical_final_pass')) {
                $table->decimal('practical_final_pass', 6, 2)->default(10.00)->after('practical_final_max');
            }
        });

        // Align breakdown columns cleanly with existing subject theory_max/practical_max values
        // so legacy subjects remain consistent without surprise pass/fail threshold shifts.
        DB::table('subjects')->orderBy('id')->chunkById(100, function ($subjects) {
            foreach ($subjects as $subject) {
                $hasPractical = (bool) ($subject->has_practical ?? false);
                $theoryMax = (float) ($subject->theory_max ?? 100);
                $theoryPass = (float) ($subject->theory_pass ?? round($theoryMax * 0.4, 2));
                $practicalMax = $hasPractical ? (float) ($subject->practical_max ?? 50) : 0.0;
                $practicalPass = $hasPractical ? (float) ($subject->practical_pass ?? round($practicalMax * 0.5, 2)) : 0.0;

                // Split theory cleanly into 20% Internal / 80% Final when using default 100/75 style
                $theoryInternalMax = round($theoryMax * 0.20, 2);
                $theoryFinalMax = round($theoryMax - $theoryInternalMax, 2);
                $theoryInternalPass = round($theoryPass * 0.20, 2);
                $theoryFinalPass = round($theoryPass - $theoryInternalPass, 2);

                // Split practical into 60% Internal / 40% Final (matches 30/20 on 50 full marks)
                $practicalInternalMax = $hasPractical ? round($practicalMax * 0.60, 2) : 0.0;
                $practicalFinalMax = $hasPractical ? round($practicalMax - $practicalInternalMax, 2) : 0.0;
                $practicalInternalPass = $hasPractical ? round($practicalPass * 0.60, 2) : 0.0;
                $practicalFinalPass = $hasPractical ? round($practicalPass - $practicalInternalPass, 2) : 0.0;

                DB::table('subjects')->where('id', $subject->id)->update([
                    'theory_internal_max' => $theoryInternalMax,
                    'theory_internal_pass' => $theoryInternalPass,
                    'theory_final_max' => $theoryFinalMax,
                    'theory_final_pass' => $theoryFinalPass,
                    'practical_internal_max' => $practicalInternalMax,
                    'practical_internal_pass' => $practicalInternalPass,
                    'practical_final_max' => $practicalFinalMax,
                    'practical_final_pass' => $practicalFinalPass,
                ]);
            }
        });

        Schema::table('marks', function (Blueprint $table) {
            if (! Schema::hasColumn('marks', 'theory_internal_mark')) {
                $table->decimal('theory_internal_mark', 6, 2)->nullable()->after('practical_mark');
            }
            if (! Schema::hasColumn('marks', 'theory_final_mark')) {
                $table->decimal('theory_final_mark', 6, 2)->nullable()->after('theory_internal_mark');
            }
            if (! Schema::hasColumn('marks', 'practical_internal_mark')) {
                $table->decimal('practical_internal_mark', 6, 2)->nullable()->after('theory_final_mark');
            }
            if (! Schema::hasColumn('marks', 'practical_final_mark')) {
                $table->decimal('practical_final_mark', 6, 2)->nullable()->after('practical_internal_mark');
            }
        });
    }

    /**
     * Reverse the migrations cleanly.
     */
    public function down(): void
    {
        Schema::table('marks', function (Blueprint $table) {
            $cols = array_filter([
                'theory_internal_mark',
                'theory_final_mark',
                'practical_internal_mark',
                'practical_final_mark',
            ], fn ($col) => Schema::hasColumn('marks', $col));

            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('subjects', function (Blueprint $table) {
            $cols = array_filter([
                'theory_internal_max',
                'theory_internal_pass',
                'theory_final_max',
                'theory_final_pass',
                'practical_internal_max',
                'practical_internal_pass',
                'practical_final_max',
                'practical_final_pass',
            ], fn ($col) => Schema::hasColumn('subjects', $col));

            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
