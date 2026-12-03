<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('my_classes') || !Schema::hasColumn('my_classes', 'code')) {
            return;
        }

        // Align Class 10 to 3-digit code '010' (e.g. 83 + 010 + 01 = 8301001)
        $class10 = DB::table('my_classes')->where('name', 'Class 10')->first();
        if ($class10 && ($class10->code === '1100' || empty($class10->code))) {
            $inUse = DB::table('my_classes')->where('code', '010')->where('id', '!=', $class10->id)->exists();
            if (!$inUse) {
                DB::table('my_classes')->where('id', $class10->id)->update(['code' => '010']);
            }
        }

        // Normalize any other 4-digit auto-backfilled codes > 999 down to unused 3-digit codes
        $used = DB::table('my_classes')->whereNotNull('code')->pluck('code')->map(fn ($c) => (string) $c)->all();
        $classes = DB::table('my_classes')->orderBy('id')->get();
        foreach ($classes as $cls) {
            $code = trim((string) $cls->code);
            if ($code !== '' && ctype_digit($code) && strlen($code) > 3) {
                $candidate = 950;
                while (in_array(str_pad((string) $candidate, 3, '0', STR_PAD_LEFT), $used, true) && $candidate > 100) {
                    $candidate--;
                }
                $newCode = str_pad((string) $candidate, 3, '0', STR_PAD_LEFT);
                $used[] = $newCode;
                DB::table('my_classes')->where('id', $cls->id)->update(['code' => $newCode]);
            } elseif ($code !== '' && ctype_digit($code) && strlen($code) < 3) {
                $newCode = str_pad($code, 3, '0', STR_PAD_LEFT);
                if (!in_array($newCode, $used, true)) {
                    $used[] = $newCode;
                    DB::table('my_classes')->where('id', $cls->id)->update(['code' => $newCode]);
                }
            }
        }
    }

    public function down(): void
    {
        // Non-destructive normalization
    }
};
