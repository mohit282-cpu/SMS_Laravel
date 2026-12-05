<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStudyMaterialFilesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('study_material_files')) {
            Schema::create('study_material_files', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('study_material_id');
                $table->string('file_path');
                $table->string('file_name');
                $table->unsignedBigInteger('file_size')->default(0);
                $table->string('file_type', 20);
                $table->string('mime_type', 100)->nullable();
                $table->boolean('is_image')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->foreign('study_material_id')
                    ->references('id')
                    ->on('study_materials')
                    ->onDelete('cascade');

                $table->index(['study_material_id', 'sort_order']);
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
        Schema::dropIfExists('study_material_files');
    }
}
