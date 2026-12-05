<?php

namespace Database\Seeders;

use App\Models\MyClass;
use App\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SubjectsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('subjects')->delete();

        $this->createSubjects();
    }

    protected function createSubjects()
    {
        $subjects = ['English Language', 'Mathematics'];
        $sub_slug = ['Eng', 'Math'];
        $teacher = User::where(['user_type' => 'teacher'])->first();
        $teacher_id = $teacher ? $teacher->id : null;
        $my_classes = MyClass::all();

        foreach ($my_classes as $my_class) {

            $defaults = [
                'has_theory' => true,
                'has_practical' => false,
                'use_internal_final' => false,
                'theory_internal_max' => 0,
                'theory_internal_pass' => 0,
                'theory_final_max' => 0,
                'theory_final_pass' => 0,
                'practical_internal_max' => 0,
                'practical_internal_pass' => 0,
                'practical_final_max' => 0,
                'practical_final_pass' => 0,
            ];

            $data = [

                array_merge($defaults, [
                    'name' => $subjects[0],
                    'slug' => $sub_slug[0],
                    'my_class_id' => $my_class->id,
                    'teacher_id' => $teacher_id
                ]),

                array_merge($defaults, [
                    'name' => $subjects[1],
                    'slug' => $sub_slug[1],
                    'my_class_id' => $my_class->id,
                    'teacher_id' => $teacher_id
                ]),

            ];

            DB::table('subjects')->insert($data);
        }

    }

}
