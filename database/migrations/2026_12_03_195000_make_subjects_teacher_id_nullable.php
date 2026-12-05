<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('subjects') || !Schema::hasColumn('subjects', 'teacher_id')) {
            return;
        }

        // Drop existing FK before altering column nullability (supports MySQL & MariaDB without doctrine/dbal)
        try {
            Schema::table('subjects', function (Blueprint $table) {
                $table->dropForeign('subjects_teacher_id_foreign');
            });
        } catch (\Throwable $e) {
            try {
                Schema::table('subjects', function (Blueprint $table) {
                    $table->dropForeign(['teacher_id']);
                });
            } catch (\Throwable $ignored) {
            }
        }

        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE `subjects` MODIFY `teacher_id` INT UNSIGNED NULL DEFAULT NULL');
        } else {
            Schema::table('subjects', function (Blueprint $table) {
                $table->unsignedInteger('teacher_id')->nullable()->change();
            });
        }

        try {
            Schema::table('subjects', function (Blueprint $table) {
                $table->foreign('teacher_id')
                    ->references('id')
                    ->on('users')
                    ->onDelete('set null');
            });
        } catch (\Throwable $ignored) {
        }
    }

    public function down(): void
    {
        // Keep nullable for backward safety
    }
};
