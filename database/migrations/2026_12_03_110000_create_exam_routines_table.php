<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('exam_routines', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('exam_id');
            $table->unsignedInteger('my_class_id');
            $table->unsignedInteger('subject_id');
            $table->string('exam_date_bs', 20);
            $table->date('exam_date')->nullable();
            $table->string('start_time', 20);
            $table->string('end_time', 20);
            $table->string('room_no', 50)->nullable();
            $table->string('instructions', 255)->nullable();
            $table->string('year', 20);
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['exam_id', 'my_class_id', 'subject_id'], 'exam_routine_unique_subject');
            $table->index(['exam_id', 'my_class_id']);

            $table->foreign('exam_id')->references('id')->on('exams')->onDelete('cascade');
            $table->foreign('my_class_id')->references('id')->on('my_classes')->onDelete('cascade');
            $table->foreign('subject_id')->references('id')->on('subjects')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('exam_routines');
    }
};
