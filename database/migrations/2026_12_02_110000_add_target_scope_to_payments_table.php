<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('payments') && !Schema::hasColumn('payments', 'target_scope')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->string('target_scope', 30)->default('all')->after('my_class_id');
            });
        }

        if (!Schema::hasTable('payment_target_students')) {
            Schema::create('payment_target_students', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('payment_id');
                $table->unsignedInteger('student_id');
                $table->timestamps();

                $table->unique(['payment_id', 'student_id'], 'payment_target_students_unique');
                $table->index('student_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('payment_target_students');

        if (Schema::hasTable('payments') && Schema::hasColumn('payments', 'target_scope')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropColumn('target_scope');
            });
        }
    }
};
