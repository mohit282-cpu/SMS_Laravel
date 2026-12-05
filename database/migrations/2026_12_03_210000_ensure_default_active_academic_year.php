<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('academic_years')) {
            return;
        }

        $hasActive = DB::table('academic_years')
            ->where('is_active', true)
            ->where('is_closed', false)
            ->exists();

        if (!$hasActive) {
            $yearBs = 2083;
            try {
                $bs = app(\App\Services\BikramSambatService::class)->adToBs(date('Y-m-d'));
                if (!empty($bs['bs_year'])) {
                    $yearBs = (int) $bs['bs_year'];
                }
            } catch (\Throwable $e) {
            }

            $existing = DB::table('academic_years')->where('year_bs', $yearBs)->first();
            if ($existing && !$existing->is_closed) {
                DB::table('academic_years')->where('id', $existing->id)->update(['is_active' => true]);
                $sessionName = (string) $existing->name;
            } elseif (DB::table('academic_years')->count() === 0) {
                $sessionName = (string) $yearBs;
                $startAd = date('Y') . '-04-14';
                $endAd = ((int) date('Y') + 1) . '-04-13';
                try {
                    $bsService = app(\App\Services\BikramSambatService::class);
                    $startAd = $bsService->bsToAd(sprintf('%04d-01-01', $yearBs))['ad_date'] ?? $startAd;
                    $endAd = $bsService->bsToAd(sprintf('%04d-12-30', $yearBs))['ad_date'] ?? $endAd;
                } catch (\Throwable $e) {
                }

                DB::table('academic_years')->insert([
                    'name' => $sessionName,
                    'year_bs' => $yearBs,
                    'start_date' => $startAd,
                    'end_date' => $endAd,
                    'start_date_bs' => sprintf('%04d-01-01', $yearBs),
                    'end_date_bs' => sprintf('%04d-12-30', $yearBs),
                    'is_active' => true,
                    'is_closed' => false,
                    'description' => "Active Academic Session {$sessionName}",
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $firstOpen = DB::table('academic_years')->where('is_closed', false)->orderByDesc('year_bs')->first();
                if ($firstOpen) {
                    DB::table('academic_years')->where('id', $firstOpen->id)->update(['is_active' => true]);
                    $sessionName = (string) $firstOpen->name;
                } else {
                    $sessionName = null;
                }
            }

            if (!empty($sessionName) && Schema::hasTable('settings')) {
                $setting = DB::table('settings')->where('type', 'current_session')->first();
                if (!$setting) {
                    DB::table('settings')->insert(['type' => 'current_session', 'description' => $sessionName]);
                } elseif (empty(trim((string) $setting->description))) {
                    DB::table('settings')->where('id', $setting->id)->update(['description' => $sessionName]);
                }
            }
        }
    }

    public function down(): void
    {
        // Keep active academic year intact
    }
};
