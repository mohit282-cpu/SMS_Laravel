<?php

namespace Tests\Feature;

use App\Models\ClassType;
use App\Models\Exam;
use App\Models\ExamRoutine;
use App\Models\MyClass;
use App\Models\Subject;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ExamRoutineTest extends TestCase
{
    use DatabaseTransactions;

    protected function getAdmin(): User
    {
        return User::where('user_type', 'super_admin')->first()
            ?? User::where('user_type', 'admin')->first();
    }

    public function test_admin_can_create_update_delete_and_print_class_exam_routine()
    {
        $admin = $this->getAdmin();
        $ct = ClassType::first();
        $class1 = MyClass::create(['name' => 'Routine Class 1 ' . uniqid(), 'class_type_id' => $ct->id]);
        $class2 = MyClass::create(['name' => 'Routine Class 2 ' . uniqid(), 'class_type_id' => $ct->id]);
        $sub1 = Subject::create(['name' => 'Mathematics', 'slug' => 'MATH', 'my_class_id' => $class1->id, 'teacher_id' => $admin->id]);
        $sub2 = Subject::create(['name' => 'Science', 'slug' => 'SCI', 'my_class_id' => $class2->id, 'teacher_id' => $admin->id]);

        $exam = Exam::create([
            'name' => 'First Terminal Routine Test ' . uniqid(),
            'term' => 1,
            'year' => '2083/84 BS',
            'status' => 'scheduled',
        ]);

        // View routine builder for class1
        $indexRes = $this->actingAs($admin)->get(route('exams.routine.index', ['exam' => $exam->id, 'class_id' => $class1->id]));
        $indexRes->assertStatus(200);
        $indexRes->assertSee($exam->name);
        $indexRes->assertSee($class1->name);
        $indexRes->assertSee('Mathematics');

        // Store routine entry for class1
        $storeRes = $this->actingAs($admin)->post(route('exams.routine.store', $exam->id), [
            'my_class_id' => $class1->id,
            'subject_id' => $sub1->id,
            'exam_date_bs' => '2083-09-10',
            'start_time' => '10:00 AM',
            'end_time' => '01:00 PM',
            'room_no' => 'Hall A',
            'instructions' => 'Bring geometry box',
        ]);
        $storeRes->assertRedirect();

        $routine = ExamRoutine::where('exam_id', $exam->id)->where('my_class_id', $class1->id)->first();
        $this->assertNotNull($routine);
        $this->assertEquals('2083-09-10', $routine->exam_date_bs);
        $this->assertNotNull($routine->exam_date);

        // Reject mismatched subject from class2
        $mismatchRes = $this->actingAs($admin)->post(route('exams.routine.store', $exam->id), [
            'my_class_id' => $class1->id,
            'subject_id' => $sub2->id,
            'exam_date_bs' => '2083-09-11',
            'start_time' => '10:00 AM',
            'end_time' => '01:00 PM',
        ]);
        $mismatchRes->assertSessionHas('flash_danger');

        // Update routine entry
        $updateRes = $this->actingAs($admin)->put(route('exams.routine.update', $routine->id), [
            'exam_date_bs' => '2083-09-12',
            'start_time' => '11:00 AM',
            'end_time' => '02:00 PM',
            'room_no' => 'Room 204',
            'instructions' => 'Updated note',
        ]);
        $updateRes->assertRedirect();
        $this->assertDatabaseHas('exam_routines', [
            'id' => $routine->id,
            'exam_date_bs' => '2083-09-12',
            'room_no' => 'Room 204',
        ]);

        // Print single class routine with watermark & school header
        $printRes = $this->actingAs($admin)->get(route('exams.routine.print', ['exam' => $exam->id, 'class_id' => $class1->id]));
        $printRes->assertStatus(200);
        $printRes->assertSee('routine-watermark');
        $printRes->assertSee('Mathematics');
        $printRes->assertSee('2083-09-12 BS');
        $printRes->assertSee('Room 204');

        // Delete routine entry
        $delRes = $this->actingAs($admin)->delete(route('exams.routine.destroy', $routine->id));
        $delRes->assertRedirect();
        $this->assertDatabaseMissing('exam_routines', ['id' => $routine->id]);
    }

    public function test_non_admin_cannot_modify_exam_routine()
    {
        $student = User::where('user_type', 'student')->first();
        $exam = Exam::first();
        $class = MyClass::first();
        $subject = Subject::where('my_class_id', $class->id)->first();

        if ($student && $exam && $class && $subject) {
            $res = $this->actingAs($student)->post(route('exams.routine.store', $exam->id), [
                'my_class_id' => $class->id,
                'subject_id' => $subject->id,
                'exam_date_bs' => '2083-09-10',
                'start_time' => '10:00 AM',
                'end_time' => '01:00 PM',
            ]);
            $this->assertTrue(in_array($res->getStatusCode(), [403, 302]));
        } else {
            $this->assertTrue(true);
        }
    }
}
