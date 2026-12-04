<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\Exam;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PracticalMarksAndLedgerTest extends TestCase
{
    use DatabaseTransactions;

    protected function getAdmin(): User
    {
        return User::where('user_type', 'super_admin')->first()
            ?: User::factory()->create(['user_type' => 'super_admin']);
    }

    protected function getTeacher(): User
    {
        return User::where('user_type', 'teacher')->first()
            ?: User::factory()->create(['user_type' => 'teacher']);
    }

    public function test_subject_can_be_created_with_and_without_practical_exception(): void
    {
        $admin = $this->getAdmin();
        $teacher = $this->getTeacher();
        $class = MyClass::first();

        // 1. Subject WITH separate Practical marks
        $resPractical = $this->actingAs($admin)->postJson(route('subjects.store'), [
            'name' => 'C Programming Lab ' . uniqid(),
            'slug' => 'CPLAB',
            'my_class_id' => $class->id,
            'teacher_id' => Qs::hash($teacher->id),
            'has_practical' => '1',
            'theory_internal_max' => 20,
            'theory_internal_pass' => 8,
            'theory_final_max' => 80,
            'theory_final_pass' => 32,
            'practical_internal_max' => 30,
            'practical_internal_pass' => 15,
            'practical_final_max' => 20,
            'practical_final_pass' => 10,
            'credit_hour' => 4,
        ]);

        $resPractical->assertStatus(200)->assertJson(['ok' => true]);

        $practicalSub = Subject::where('slug', 'CPLAB')->where('my_class_id', $class->id)->latest('id')->first();
        $this->assertNotNull($practicalSub);
        $this->assertTrue($practicalSub->has_practical);
        $this->assertEquals(100.0, (float) $practicalSub->theory_max);
        $this->assertEquals(50.0, (float) $practicalSub->practical_max);
        $this->assertEquals(150.0, (float) $practicalSub->total_max);
        $this->assertEquals(20.0, (float) $practicalSub->theory_internal_max);
        $this->assertEquals(30.0, (float) $practicalSub->practical_internal_max);

        // 2. Subject WITHOUT practical (Practical Exception checkbox unchecked)
        $resTheoryOnly = $this->actingAs($admin)->postJson(route('subjects.store'), [
            'name' => 'Engineering Mathematics III ' . uniqid(),
            'slug' => 'EMATH',
            'my_class_id' => $class->id,
            'teacher_id' => Qs::hash($teacher->id),
            'theory_internal_max' => 20,
            'theory_internal_pass' => 8,
            'theory_final_max' => 80,
            'theory_final_pass' => 32,
            'credit_hour' => 4,
        ]);

        $resTheoryOnly->assertStatus(200)->assertJson(['ok' => true]);

        $mathSub = Subject::where('slug', 'EMATH')->where('my_class_id', $class->id)->latest('id')->first();
        $this->assertNotNull($mathSub);
        $this->assertFalse($mathSub->has_practical);
        $this->assertEquals(100.0, (float) $mathSub->theory_max);
        $this->assertEquals(0.0, (float) $mathSub->practical_max);
        $this->assertEquals(100.0, (float) $mathSub->total_max);

        // 3. Updating a subject to toggle practical exception clears practical max cleanly
        $resUpdate = $this->actingAs($admin)->putJson(route('subjects.update', $practicalSub->id), [
            'name' => $practicalSub->name,
            'slug' => 'CPLAB',
            'my_class_id' => $class->id,
            'teacher_id' => Qs::hash($teacher->id),
            'theory_internal_max' => 20,
            'theory_internal_pass' => 8,
            'theory_final_max' => 80,
            'theory_final_pass' => 32,
            'credit_hour' => 4,
        ]);

        $resUpdate->assertStatus(200)->assertJson(['ok' => true]);
        $practicalSub->refresh();
        $this->assertFalse($practicalSub->has_practical);
        $this->assertEquals(0.0, (float) $practicalSub->practical_max);
        $this->assertEquals(100.0, (float) $practicalSub->total_max);
    }

    public function test_teacher_can_enter_separate_internal_final_marks_and_view_ctevt_ledger(): void
    {
        $teacher = $this->getTeacher();
        $admin = $this->getAdmin();
        $class = MyClass::first();
        $section = Section::where('my_class_id', $class->id)->first();
        $year = Qs::getCurrentSession();

        $exam = Exam::create([
            'name' => 'CTEVT Ledger Exam ' . uniqid(),
            'term' => 1,
            'year' => $year,
            'status' => 'draft',
        ]);

        // Ensure two students exist in this class/section
        $st1 = User::factory()->create(['user_type' => 'student', 'name' => 'Aashish Test', 'username' => 'st_' . uniqid(), 'email' => 'st_' . uniqid() . '@test.com']);
        $st2 = User::factory()->create(['user_type' => 'student', 'name' => 'Bijay Fail Test', 'username' => 'st_' . uniqid(), 'email' => 'st_' . uniqid() . '@test.com']);

        StudentRecord::create([
            'user_id' => $st1->id,
            'my_class_id' => $class->id,
            'section_id' => $section->id,
            'adm_no' => 'ADM-' . rand(1000, 9999),
            'roll_no' => '1700101',
            'session' => $year,
            'year_admitted' => '2082',
        ]);
        StudentRecord::create([
            'user_id' => $st2->id,
            'my_class_id' => $class->id,
            'section_id' => $section->id,
            'adm_no' => 'ADM-' . rand(1000, 9999),
            'roll_no' => '1700102',
            'session' => $year,
            'year_admitted' => '2082',
        ]);

        $practicalSub = Subject::create([
            'name' => 'Digital Logic Ledger',
            'slug' => 'DLOG',
            'my_class_id' => $class->id,
            'teacher_id' => $teacher->id,
            'has_practical' => true,
            'theory_internal_max' => 20,
            'theory_internal_pass' => 8,
            'theory_final_max' => 80,
            'theory_final_pass' => 32,
            'theory_max' => 100,
            'theory_pass' => 40,
            'practical_internal_max' => 30,
            'practical_internal_pass' => 15,
            'practical_final_max' => 20,
            'practical_final_pass' => 10,
            'practical_max' => 50,
            'practical_pass' => 25,
            'total_max' => 150,
            'total_pass' => 65,
            'credit_hour' => 4.0,
        ]);

        $mathSub = Subject::create([
            'name' => 'Applied Math Ledger',
            'slug' => 'AMATH',
            'my_class_id' => $class->id,
            'teacher_id' => $teacher->id,
            'has_practical' => false,
            'theory_internal_max' => 20,
            'theory_internal_pass' => 8,
            'theory_final_max' => 80,
            'theory_final_pass' => 32,
            'theory_max' => 100,
            'theory_pass' => 40,
            'practical_internal_max' => 0,
            'practical_internal_pass' => 0,
            'practical_final_max' => 0,
            'practical_final_pass' => 0,
            'practical_max' => 0,
            'practical_pass' => 0,
            'total_max' => 100,
            'total_pass' => 40,
            'credit_hour' => 4.0,
        ]);

        $mkP1 = Mark::create(['exam_id' => $exam->id, 'student_id' => $st1->id, 'subject_id' => $practicalSub->id, 'my_class_id' => $class->id, 'section_id' => $section->id, 'year' => $year]);
        $mkP2 = Mark::create(['exam_id' => $exam->id, 'student_id' => $st2->id, 'subject_id' => $practicalSub->id, 'my_class_id' => $class->id, 'section_id' => $section->id, 'year' => $year]);
        $mkM1 = Mark::create(['exam_id' => $exam->id, 'student_id' => $st1->id, 'subject_id' => $mathSub->id, 'my_class_id' => $class->id, 'section_id' => $section->id, 'year' => $year]);
        $mkM2 = Mark::create(['exam_id' => $exam->id, 'student_id' => $st2->id, 'subject_id' => $mathSub->id, 'my_class_id' => $class->id, 'section_id' => $section->id, 'year' => $year]);

        // Reject excessive Theory Internal score (> 20)
        $badRes = $this->actingAs($teacher)->putJson(route('marks.update', [$exam->id, $class->id, $section->id, $practicalSub->id]), [
            'theory_internal_' . $mkP1->id => 25,
            'theory_final_' . $mkP1->id => 50,
            'practical_internal_' . $mkP1->id => 20,
            'practical_final_' . $mkP1->id => 15,
        ]);
        $badRes->assertStatus(422);

        // Save valid split Theory (I + F) and Practical (I + F) for Digital Logic
        $okPractical = $this->actingAs($teacher)->putJson(route('marks.update', [$exam->id, $class->id, $section->id, $practicalSub->id]), [
            'theory_internal_' . $mkP1->id => 18,
            'theory_final_' . $mkP1->id => 62,
            'practical_internal_' . $mkP1->id => 26,
            'practical_final_' . $mkP1->id => 16,
            // Student 2 fails Theory Final (18 < 32)
            'theory_internal_' . $mkP2->id => 10,
            'theory_final_' . $mkP2->id => 18,
            'practical_internal_' . $mkP2->id => 24,
            'practical_final_' . $mkP2->id => 12,
        ]);
        $okPractical->assertStatus(200)->assertJson(['ok' => true]);

        $mkP1->refresh();
        $mkP2->refresh();
        $this->assertEquals(80.0, (float) $mkP1->theory_mark);
        $this->assertEquals(42.0, (float) $mkP1->practical_mark);
        $this->assertEquals(122.0, (float) $mkP1->total_mark);
        $this->assertTrue($mkP1->is_passed);

        $this->assertEquals(28.0, (float) $mkP2->theory_mark);
        $this->assertFalse($mkP2->is_passed);
        $this->assertEquals('NG', $mkP2->grade_name);

        // Save Theory-only marks for Applied Math Ledger
        $okMath = $this->actingAs($teacher)->putJson(route('marks.update', [$exam->id, $class->id, $section->id, $mathSub->id]), [
            'theory_internal_' . $mkM1->id => 16,
            'theory_final_' . $mkM1->id => 64,
            'theory_internal_' . $mkM2->id => 12,
            'theory_final_' . $mkM2->id => 40,
        ]);
        $okMath->assertStatus(200)->assertJson(['ok' => true]);

        // Verify Ledger Preview renders CTEVT structure properly
        $ledgerRes = $this->actingAs($admin)->get(route('marks.tabulation', [$exam->id, $class->id, $section->id]));
        $ledgerRes->assertStatus(200);
        $ledgerRes->assertSee('Marks Ledger Statement');
        $ledgerRes->assertSee('Digital Logic Ledger');
        $ledgerRes->assertSee('Practical');
        $ledgerRes->assertSee('Applied Math Ledger');
        $ledgerRes->assertDontSee('Applied Math Ledger Practical');
        $ledgerRes->assertSee('Full Marks');
        $ledgerRes->assertSee('Pass Marks');
        $ledgerRes->assertSee('Grand Total');
        $ledgerRes->assertSee('ledger-fail-cell');
        $ledgerRes->assertSee('ledger-status-fail');

        // Verify Print view renders cleanly
        $printRes = $this->actingAs($admin)->get(route('marks.print_tabulation', [$exam->id, $class->id, $section->id]));
        $printRes->assertStatus(200);
        $printRes->assertSee('Marks Ledger Statement');
        $printRes->assertSee('AASHISH TEST');
        $printRes->assertSee('BIJAY FAIL TEST');
    }

    public function test_direct_theory_and_practical_marks_entry_and_ledger(): void
    {
        $admin = $this->getAdmin();
        $teacher = $this->getTeacher();
        $class = MyClass::first();
        $section = Section::where('my_class_id', $class->id)->first();
        $year = Qs::getCurrentSession();

        $exam = Exam::create([
            'name' => 'Direct Scheme Term ' . uniqid(),
            'term' => 1,
            'year' => $year,
            'status' => 'draft',
        ]);

        // Create subject with direct Theory (75/27) + Practical (25/10), use_internal_final = 0
        $resSub = $this->actingAs($admin)->postJson(route('subjects.store'), [
            'name' => 'Physics Direct ' . uniqid(),
            'slug' => 'PHYD',
            'my_class_id' => $class->id,
            'teacher_id' => Qs::hash($teacher->id),
            'has_theory' => '1',
            'has_practical' => '1',
            'use_internal_final' => '0',
            'theory_max' => 75,
            'theory_pass' => 27,
            'practical_max' => 25,
            'practical_pass' => 10,
            'credit_hour' => 4,
        ]);
        $resSub->assertStatus(200)->assertJson(['ok' => true]);

        $sub = Subject::where('slug', 'PHYD')->where('my_class_id', $class->id)->latest('id')->first();
        $this->assertNotNull($sub);
        $this->assertTrue($sub->has_theory);
        $this->assertTrue($sub->has_practical);
        $this->assertFalse($sub->use_internal_final);
        $this->assertEquals(75.0, (float) $sub->theory_max);
        $this->assertEquals(27.0, (float) $sub->theory_pass);
        $this->assertEquals(25.0, (float) $sub->practical_max);
        $this->assertEquals(10.0, (float) $sub->practical_pass);
        $this->assertEquals(0.0, (float) $sub->theory_internal_max);
        $this->assertEquals(0.0, (float) $sub->theory_final_max);

        $stPass = User::factory()->create(['user_type' => 'student', 'name' => 'DIRECT PASS STUDENT']);
        StudentRecord::create([
            'user_id' => $stPass->id,
            'my_class_id' => $class->id,
            'section_id' => $section->id,
            'adm_no' => 'ADM-' . uniqid(),
            'session' => $year,
            'roll_no' => '8301091',
        ]);

        $stFail = User::factory()->create(['user_type' => 'student', 'name' => 'DIRECT FAIL STUDENT']);
        StudentRecord::create([
            'user_id' => $stFail->id,
            'my_class_id' => $class->id,
            'section_id' => $section->id,
            'adm_no' => 'ADM-' . uniqid(),
            'session' => $year,
            'roll_no' => '8301092',
        ]);

        $mkPass = Mark::create(['exam_id' => $exam->id, 'student_id' => $stPass->id, 'subject_id' => $sub->id, 'my_class_id' => $class->id, 'section_id' => $section->id, 'year' => $year]);
        $mkFail = Mark::create(['exam_id' => $exam->id, 'student_id' => $stFail->id, 'subject_id' => $sub->id, 'my_class_id' => $class->id, 'section_id' => $section->id, 'year' => $year]);

        // Manage page renders direct inputs (theory_ / practical_) and NOT split inputs
        $manageRes = $this->actingAs($teacher)->get(route('marks.manage', [$exam->id, $class->id, $section->id, $sub->id]));
        $manageRes->assertStatus(200);
        $manageRes->assertSee('name="theory_' . $mkPass->id . '"', false);
        $manageRes->assertSee('name="practical_' . $mkPass->id . '"', false);
        $manageRes->assertDontSee('name="theory_internal_' . $mkPass->id . '"', false);

        // Save direct marks
        $saveRes = $this->actingAs($teacher)->putJson(route('marks.update', [$exam->id, $class->id, $section->id, $sub->id]), [
            'theory_' . $mkPass->id => 60,
            'practical_' . $mkPass->id => 22,
            'theory_' . $mkFail->id => 20, // < 27 fail
            'practical_' . $mkFail->id => 22,
        ]);
        $saveRes->assertStatus(200)->assertJson(['ok' => true]);

        $mkPass->refresh();
        $mkFail->refresh();
        $this->assertEquals(82.0, (float) $mkPass->total_mark);
        $this->assertTrue($mkPass->is_passed);
        $this->assertFalse($mkFail->is_passed);
        $this->assertEquals('NG', $mkFail->grade_name);

        // Ledger renders compact TH / PR columns
        $ledgerRes = $this->actingAs($admin)->get(route('marks.tabulation', [$exam->id, $class->id, $section->id]));
        $ledgerRes->assertStatus(200);
        $ledgerRes->assertSee('DIRECT PASS STUDENT');
        $ledgerRes->assertSee('ledger-fail-cell');
        $ledgerRes->assertSee('ledger-status-fail');
    }

    public function test_practical_only_and_removed_final_marks_workflows(): void
    {
        $admin = $this->getAdmin();
        $teacher = $this->getTeacher();
        $class = MyClass::first();
        $section = Section::where('my_class_id', $class->id)->first();
        $year = Qs::getCurrentSession();

        $exam = Exam::create([
            'name' => 'Component Toggle Exam ' . uniqid(),
            'term' => 1,
            'year' => $year,
            'status' => 'draft',
        ]);

        // 1. Practical-Only subject (Theory disabled)
        $resPrOnly = $this->actingAs($admin)->postJson(route('subjects.store'), [
            'name' => 'Workshop Lab Only ' . uniqid(),
            'slug' => 'WKLAB',
            'my_class_id' => $class->id,
            'teacher_id' => Qs::hash($teacher->id),
            'has_theory' => '0',
            'has_practical' => '1',
            'use_internal_final' => '0',
            'practical_max' => 50,
            'practical_pass' => 20,
            'credit_hour' => 2,
        ]);
        $resPrOnly->assertStatus(200)->assertJson(['ok' => true]);

        $prOnlySub = Subject::where('slug', 'WKLAB')->where('my_class_id', $class->id)->latest('id')->first();
        $this->assertFalse($prOnlySub->has_theory);
        $this->assertTrue($prOnlySub->has_practical);
        $this->assertEquals(0.0, (float) $prOnlySub->theory_max);
        $this->assertEquals(50.0, (float) $prOnlySub->practical_max);

        // 2. Theory with Internal-Only (Final Marks removed = 0)
        $resNoFinal = $this->actingAs($admin)->postJson(route('subjects.store'), [
            'name' => 'Seminar Internal Only ' . uniqid(),
            'slug' => 'SEMINT',
            'my_class_id' => $class->id,
            'teacher_id' => Qs::hash($teacher->id),
            'has_theory' => '1',
            'has_practical' => '0',
            'use_internal_final' => '1',
            'theory_internal_max' => 50,
            'theory_internal_pass' => 20,
            'theory_final_max' => 0,
            'theory_final_pass' => 0,
            'credit_hour' => 1,
        ]);
        $resNoFinal->assertStatus(200)->assertJson(['ok' => true]);

        $noFinalSub = Subject::where('slug', 'SEMINT')->where('my_class_id', $class->id)->latest('id')->first();
        $this->assertTrue($noFinalSub->use_internal_final);
        $this->assertEquals(50.0, (float) $noFinalSub->theory_internal_max);
        $this->assertEquals(0.0, (float) $noFinalSub->theory_final_max);
        $this->assertEquals(50.0, (float) $noFinalSub->theory_max);

        $st = User::factory()->create(['user_type' => 'student', 'name' => 'COMPONENT TOGGLE STUDENT']);
        StudentRecord::create([
            'user_id' => $st->id,
            'my_class_id' => $class->id,
            'section_id' => $section->id,
            'adm_no' => 'ADM-' . uniqid(),
            'session' => $year,
            'roll_no' => '8301095',
        ]);

        $mkPr = Mark::create(['exam_id' => $exam->id, 'student_id' => $st->id, 'subject_id' => $prOnlySub->id, 'my_class_id' => $class->id, 'section_id' => $section->id, 'year' => $year]);
        $mkNoFin = Mark::create(['exam_id' => $exam->id, 'student_id' => $st->id, 'subject_id' => $noFinalSub->id, 'my_class_id' => $class->id, 'section_id' => $section->id, 'year' => $year]);

        // Practical-Only manage screen omits theory inputs and accepts practical_
        $managePr = $this->actingAs($teacher)->get(route('marks.manage', [$exam->id, $class->id, $section->id, $prOnlySub->id]));
        $managePr->assertStatus(200);
        $managePr->assertDontSee('name="theory_' . $mkPr->id . '"', false);
        $managePr->assertSee('name="practical_' . $mkPr->id . '"', false);

        // Reject submitting theory marks on a Practical-Only subject
        $this->actingAs($teacher)->putJson(route('marks.update', [$exam->id, $class->id, $section->id, $prOnlySub->id]), [
            'theory_' . $mkPr->id => 10,
            'practical_' . $mkPr->id => 40,
        ])->assertStatus(422);

        $this->actingAs($teacher)->putJson(route('marks.update', [$exam->id, $class->id, $section->id, $prOnlySub->id]), [
            'practical_' . $mkPr->id => 40,
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $mkPr->refresh();
        $this->assertEquals(40.0, (float) $mkPr->total_mark);
        $this->assertTrue($mkPr->is_passed);

        // Internal-only manage screen hides Final input and saves Internal only
        $manageNoFin = $this->actingAs($teacher)->get(route('marks.manage', [$exam->id, $class->id, $section->id, $noFinalSub->id]));
        $manageNoFin->assertStatus(200);
        $manageNoFin->assertSee('name="theory_internal_' . $mkNoFin->id . '"', false);
        $manageNoFin->assertDontSee('name="theory_final_' . $mkNoFin->id . '"', false);

        $this->actingAs($teacher)->putJson(route('marks.update', [$exam->id, $class->id, $section->id, $noFinalSub->id]), [
            'theory_internal_' . $mkNoFin->id => 42,
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $mkNoFin->refresh();
        $this->assertEquals(42.0, (float) $mkNoFin->total_mark);
        $this->assertTrue($mkNoFin->is_passed);
    }

    public function test_per_subject_quick_scheme_edit_updates_individual_subject_and_pages(): void
    {
        $admin = $this->getAdmin();
        $class = MyClass::first();

        $subA = Subject::create([
            'name' => 'Editable Subject A ' . uniqid(),
            'slug' => 'EDITA',
            'my_class_id' => $class->id,
            'has_theory' => true,
            'has_practical' => false,
            'use_internal_final' => false,
            'theory_max' => 100,
            'theory_pass' => 40,
            'total_max' => 100,
            'total_pass' => 40,
            'credit_hour' => 4.0,
        ]);

        $subB = Subject::create([
            'name' => 'Untouched Subject B ' . uniqid(),
            'slug' => 'EDITB',
            'my_class_id' => $class->id,
            'has_theory' => true,
            'has_practical' => false,
            'use_internal_final' => false,
            'theory_max' => 100,
            'theory_pass' => 40,
            'total_max' => 100,
            'total_pass' => 40,
            'credit_hour' => 4.0,
        ]);

        // Quick-edit SubA individually to Theory (60/24) + Practical (40/16)
        $patchRes = $this->actingAs($admin)->patchJson(route('subjects.update_scheme', $subA->id), [
            'has_theory' => '1',
            'has_practical' => '1',
            'use_internal_final' => '0',
            'theory_max' => 60,
            'theory_pass' => 24,
            'practical_max' => 40,
            'practical_pass' => 16,
            'credit_hour' => 3.5,
        ]);
        $patchRes->assertStatus(200)
            ->assertJson(['ok' => true])
            ->assertJsonPath('scheme.theory_max', 60)
            ->assertJsonPath('scheme.practical_max', 40)
            ->assertJsonPath('scheme.has_practical', true);

        $subA->refresh();
        $subB->refresh();
        $this->assertTrue($subA->has_practical);
        $this->assertEquals(60.0, (float) $subA->theory_max);
        $this->assertEquals(40.0, (float) $subA->practical_max);
        $this->assertEquals(3.5, (float) $subA->credit_hour);

        // SubB remained untouched
        $this->assertFalse($subB->has_practical);
        $this->assertEquals(100.0, (float) $subB->theory_max);

        // /subjects index shows quick-edit button and modal
        $indexRes = $this->actingAs($admin)->get(route('subjects.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('quickSubjectSchemeModal');
        $indexRes->assertSee(route('subjects.update_scheme', $subA->id));
    }
}
