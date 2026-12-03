<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('my_classes') && !Schema::hasColumn('my_classes', 'code')) {
            Schema::table('my_classes', function (Blueprint $table) {
                $table->string('code', 20)->nullable()->after('name');
            });
        }

        if (Schema::hasTable('student_records') && !Schema::hasColumn('student_records', 'roll_no')) {
            Schema::table('student_records', function (Blueprint $table) {
                $table->unsignedInteger('roll_no')->nullable()->after('adm_no');
            });
        }

        // Backfill deterministic 3-digit class/department codes for existing classes without a code
        if (Schema::hasTable('my_classes') && Schema::hasColumn('my_classes', 'code')) {
            $usedCodes = DB::table('my_classes')
                ->whereNotNull('code')
                ->where('code', '!=', '')
                ->pluck('code')
                ->map(fn ($c) => (string) $c)
                ->all();

            $classes = DB::table('my_classes')->orderBy('id')->get(['id', 'code']);
            foreach ($classes as $cls) {
                if (!empty($cls->code)) {
                    continue;
                }
                $candidate = (string) ($cls->id * 100);
                while (in_array($candidate, $usedCodes, true)) {
                    $candidate = (string) ((int) $candidate + 1);
                }
                $usedCodes[] = $candidate;
                DB::table('my_classes')->where('id', $cls->id)->update(['code' => $candidate]);
            }
        }

        // Backfill progressive roll numbers per (my_class_id, year_admitted/session)
        if (Schema::hasTable('student_records') && Schema::hasColumn('student_records', 'roll_no')) {
            $groups = DB::table('student_records')
                ->orderBy('my_class_id')
                ->orderBy('year_admitted')
                ->orderBy('id')
                ->get(['id', 'my_class_id', 'year_admitted', 'session', 'roll_no']);

            $counters = [];
            foreach ($groups as $sr) {
                $key = ($sr->my_class_id ?? 0) . '|' . ($sr->year_admitted ?: $sr->session ?: '');
                if (!isset($counters[$key])) {
                    $counters[$key] = (int) (DB::table('student_records')
                        ->where('my_class_id', $sr->my_class_id)
                        ->where('year_admitted', $sr->year_admitted)
                        ->max('roll_no') ?? 0);
                }
                if (empty($sr->roll_no)) {
                    $counters[$key]++;
                    DB::table('student_records')->where('id', $sr->id)->update(['roll_no' => $counters[$key]]);
                }
            }
        }

        // Standardize Academic Years to single BS batch name (e.g. 2082, 2083) & Baishakh 1 - Chaitra 30
        if (Schema::hasTable('academic_years')) {
            $years = DB::table('academic_years')->get();
            foreach ($years as $ay) {
                if (empty($ay->year_bs)) {
                    continue;
                }
                $yearBs = (int) $ay->year_bs;
                $newName = (string) $yearBs;
                $updates = [
                    'name' => $newName,
                    'start_date_bs' => sprintf('%04d-01-01', $yearBs),
                    'end_date_bs' => sprintf('%04d-12-30', $yearBs),
                ];
                if (!empty($ay->description)) {
                    $updates['description'] = preg_replace('/\b(\d{4})\/\d{2,4}(?:\s*BS)?\b/i', '$1', $ay->description);
                }
                DB::table('academic_years')->where('id', $ay->id)->update($updates);
            }
        }

        // Normalize stored BS session/year strings across tables (e.g. "2083/84 BS" or "2083 BS" -> "2083")
        $normalize = static function (?string $value): ?string {
            if ($value === null) {
                return null;
            }
            $trimmed = trim($value);
            if (preg_match('/^(\d{4})\s*\/\s*\d{2,4}(?:\s*BS)?$/i', $trimmed, $m)) {
                return $m[1];
            }
            if (preg_match('/^(\d{4})\s+BS$/i', $trimmed, $m)) {
                return $m[1];
            }
            return $value;
        };

        if (Schema::hasTable('settings')) {
            $setting = DB::table('settings')->where('type', 'current_session')->first();
            if ($setting) {
                $normalized = $normalize($setting->description);
                if ($normalized !== $setting->description) {
                    DB::table('settings')->where('id', $setting->id)->update(['description' => $normalized]);
                }
            }
        }

        $tableColumns = [
            'student_records' => ['session'],
            'exams' => ['year'],
            'payments' => ['year'],
            'payment_records' => ['year'],
            'receipts' => ['year'],
            'marks' => ['year'],
            'exam_records' => ['year'],
            'exam_routines' => ['year'],
            'time_table_records' => ['year'],
            'promotions' => ['from_session', 'to_session'],
        ];

        foreach ($tableColumns as $table => $cols) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            foreach ($cols as $col) {
                if (!Schema::hasColumn($table, $col)) {
                    continue;
                }
                $distinctValues = DB::table($table)->select($col)->distinct()->pluck($col);
                foreach ($distinctValues as $val) {
                    if ($val === null) {
                        continue;
                    }
                    $norm = $normalize((string) $val);
                    if ($norm !== (string) $val) {
                        DB::table($table)->where($col, $val)->update([$col => $norm]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('student_records') && Schema::hasColumn('student_records', 'roll_no')) {
            Schema::table('student_records', function (Blueprint $table) {
                $table->dropColumn('roll_no');
            });
        }

        if (Schema::hasTable('my_classes') && Schema::hasColumn('my_classes', 'code')) {
            Schema::table('my_classes', function (Blueprint $table) {
                $table->dropColumn('code');
            });
        }
    }
};
