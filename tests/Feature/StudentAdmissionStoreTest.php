<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\AcademicYear;
use App\Models\ClassType;
use App\Models\MyClass;
use App\Models\Section;
use App\Models\Setting;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentAdmissionStoreTest extends TestCase
{
    use DatabaseTransactions;

    protected $admin;
    protected $class;
    protected $section;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('user_type', 'admin')->first()
            ?: User::factory()->create(['user_type' => 'admin']);

        $classType = ClassType::first() ?: ClassType::create(['name' => 'Secondary', 'code' => 'S']);
        $this->class = MyClass::first() ?: MyClass::create(['name' => 'Grade 10', 'class_type_id' => $classType->id]);
        $this->section = Section::where('my_class_id', $this->class->id)->first()
            ?: Section::create(['name' => 'A', 'my_class_id' => $this->class->id, 'active' => 1]);
    }

    public function test_structured_student_id_progressive_roll_and_default_credentials(): void
    {
        $classType = ClassType::first() ?: ClassType::create(['name' => 'Secondary', 'code' => 'S']);
        $deptClass = MyClass::create([
            'name' => 'Test Dept 700',
            'code' => '700',
            'class_type_id' => $classType->id,
        ]);
        $deptSection = Section::create([
            'name' => 'A',
            'my_class_id' => $deptClass->id,
            'active' => 1,
        ]);

        // Seed 27th student record in batch 2081 so the next admitted student becomes roll 28 (8170028)
        $seedStudentUser = User::factory()->create(['user_type' => 'student']);
        StudentRecord::create([
            'user_id' => $seedStudentUser->id,
            'my_class_id' => $deptClass->id,
            'section_id' => $deptSection->id,
            'adm_no' => '8170027',
            'roll_no' => 27,
            'year_admitted' => '2081',
            'session' => '2081',
        ]);

        $payload = [
            'name' => 'Subin Shrestha',
            'gender' => 'Male',
            'year_admitted' => '2081',
            'my_class_id' => $deptClass->id,
            'section_id' => $deptSection->id,
            'address' => 'Ward 4, Itahari, Sunsari',
            'nal_id' => 1,
            'state_id' => 1,
            'lga_id' => 1,
            'parent_name' => 'Sita Sharma',
            'parent_phone' => '9800001234',
        ];

        $response = $this->actingAs($this->admin)
            ->postJson(route('students.store'), $payload);

        $response->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'student_id' => '8170028',
                'roll_no' => 28,
                'student_password' => 'Student@12',
                'parent_password' => 'Parent@12',
            ]);

        $createdUser = User::where('username', '8170028')->first();
        $this->assertNotNull($createdUser);
        $this->assertTrue(Hash::check('Student@12', $createdUser->password));

        $record = StudentRecord::where('user_id', $createdUser->id)->first();
        $this->assertNotNull($record);
        $this->assertSame('8170028', $record->adm_no);
        $this->assertSame(28, (int) $record->roll_no);

        // Verify generated student credentials authenticate via username & Student@12
        $this->assertTrue(Auth::attempt(['username' => '8170028', 'password' => 'Student@12']));
        Auth::logout();

        // Verify parent default password & auto-generated email (firstname + 2 random digits)
        $parentUser = User::find($record->my_parent_id);
        $this->assertNotNull($parentUser);
        $this->assertTrue(Hash::check('Parent@12', $parentUser->password));
        $this->assertMatchesRegularExpression('/^sita\d{2}@/i', $parentUser->email);

        // Admit another student in same batch & class and verify progressive roll 29 -> 8170029
        $payload2 = [
            'name' => 'Nabin Gurung',
            'gender' => 'Male',
            'year_admitted' => '2081',
            'my_class_id' => $deptClass->id,
            'section_id' => $deptSection->id,
            'address' => 'Pokhara, Kaski',
            'nal_id' => 1,
            'state_id' => 1,
            'lga_id' => 1,
        ];

        $response2 = $this->actingAs($this->admin)
            ->postJson(route('students.store'), $payload2);

        $response2->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'student_id' => '8170029',
                'roll_no' => 29,
                'student_password' => 'Student@12',
            ]);
    }

    public function test_academic_year_store_uses_single_batch_year_and_baishakh_to_chaitra_30(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('academic_years.store'), [
                'year_bs' => 2085,
                'description' => 'Batch 2085 session',
            ]);

        $response->assertRedirect();
        $ay = AcademicYear::where('year_bs', 2085)->latest('id')->first();
        $this->assertNotNull($ay);
        $this->assertSame('2085', $ay->name);
        $this->assertSame('2085-01-01', $ay->start_date_bs);
        $this->assertSame('2085-12-30', $ay->end_date_bs);
    }

    public function test_duplicate_adm_no_returns_422_validation_error_not_500(): void
    {
        Setting::updateOrCreate(['type' => 'system_title'], ['description' => 'Apex Model Secondary School']);

        $ct = $this->class->class_type->code;
        $existingAdm = 'CUSTOMDUP999';
        $fullAdmNo = 'APEX MODEL SECONDARY SCHOOL/' . $ct . '/2026/' . $existingAdm;

        $existingUser = User::factory()->create([
            'user_type' => 'student',
            'username' => $fullAdmNo,
        ]);

        StudentRecord::create([
            'user_id' => $existingUser->id,
            'my_class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'adm_no' => $fullAdmNo,
            'year_admitted' => '2026',
            'session' => Qs::getCurrentSession(),
        ]);

        $payload = [
            'name' => 'Prabesh Adhikari',
            'gender' => 'Male',
            'year_admitted' => '2026',
            'adm_no' => $existingAdm,
            'my_class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'address' => 'Bargachi, Biratnagar, Morang',
            'nal_id' => 1,
            'state_id' => 1,
            'lga_id' => 1,
        ];

        $response = $this->actingAs($this->admin)
            ->postJson(route('students.store'), $payload);

        $response->assertStatus(422);
        $response->assertJsonStructure(['msg']);
    }

    public function test_app_code_helper_returns_system_title_or_default(): void
    {
        Setting::updateOrCreate(['type' => 'system_title'], ['description' => 'Apex Model Secondary School']);
        $this->assertSame('Apex Model Secondary School', Qs::getAppCode());

        Setting::updateOrCreate(['type' => 'system_title'], ['description' => 'AMSS']);
        $this->assertSame('AMSS', Qs::getAppCode());

        Setting::updateOrCreate(['type' => 'system_title'], ['description' => 'SMS Academy']);
        $this->assertSame('SMS Academy', Qs::getAppCode());
    }

    public function test_students_create_page_renders_with_novalidate_and_single_submit_handler(): void
    {
        $response = $this->actingAs($this->admin)->get(route('students.create'));

        $response->assertStatus(200);
        $response->assertSee('id="ajax-reg"', false);
        $response->assertSee('novalidate', false);
        $response->assertDontSee('id="ajax-reg" method="post" enctype="multipart/form-data" class="ajax-store"', false);
        $response->assertSee('id="ajax-btn"', false);
        $response->assertSee('data-text="Complete Student Admission"', false);
        $response->assertSee("$('#ajax-reg').off('submit').on('submit'", false);
    }

    public function test_session_83_class_10_generates_8301001_and_cleans_orphan_parent_on_delete(): void
    {
        $superAdmin = User::where('user_type', 'super_admin')->first()
            ?: User::factory()->create(['user_type' => 'super_admin']);

        $classType = ClassType::first() ?: ClassType::create(['name' => 'Secondary', 'code' => 'S']);
        $class10 = MyClass::create([
            'name' => 'Test Class 10 ZeroPad',
            'code' => '10', // unpadded input should format as 010 in ID
            'class_type_id' => $classType->id,
        ]);
        $sec = Section::create([
            'name' => 'A',
            'my_class_id' => $class10->id,
            'active' => 1,
        ]);

        // 1. Admit first student in session 2083, class code 10 (010), with new parent & no parent_email
        $resp1 = $this->actingAs($this->admin)->postJson(route('students.store'), [
            'name' => 'Ramesh Karki',
            'gender' => 'Male',
            'year_admitted' => '2083',
            'my_class_id' => $class10->id,
            'section_id' => $sec->id,
            'address' => 'Biratnagar 4, Morang',
            'nal_id' => 1,
            'state_id' => 1,
            'lga_id' => 1,
            'parent_name' => 'Hari Karki',
            'parent_phone' => '9800008877',
        ]);

        $resp1->assertStatus(200)->assertJson([
            'ok' => true,
            'student_id' => '8301001',
            'roll_no' => 1,
            'student_password' => 'Student@12',
            'parent_password' => 'Parent@12',
        ]);

        $student1User = User::where('username', '8301001')->firstOrFail();
        $sr1 = StudentRecord::where('user_id', $student1User->id)->firstOrFail();
        $parentUser = User::findOrFail($sr1->my_parent_id);
        $this->assertMatchesRegularExpression('/^hari\d{2}@/i', $parentUser->email);

        // 2. Admit second sibling sharing same parent
        $resp2 = $this->actingAs($this->admin)->postJson(route('students.store'), [
            'name' => 'Gita Karki',
            'gender' => 'Female',
            'year_admitted' => '2083',
            'my_class_id' => $class10->id,
            'section_id' => $sec->id,
            'address' => 'Biratnagar 4, Morang',
            'nal_id' => 1,
            'state_id' => 1,
            'lga_id' => 1,
            'my_parent_id' => Qs::hash($parentUser->id),
        ]);

        $resp2->assertStatus(200)->assertJson([
            'ok' => true,
            'student_id' => '8301002',
            'roll_no' => 2,
        ]);
        $student2User = User::where('username', '8301002')->firstOrFail();

        // 3. Delete first sibling -> shared parent must remain intact
        $this->actingAs($superAdmin)->delete(route('students.destroy', Qs::hash($student1User->id)))->assertRedirect();
        $this->assertNull(User::find($student1User->id));
        $this->assertNotNull(User::find($parentUser->id), 'Shared parent must NOT be deleted while second sibling exists');

        // 4. Delete second (last) sibling -> orphan parent must be cleaned up automatically
        $this->actingAs($superAdmin)->delete(route('students.destroy', Qs::hash($student2User->id)))->assertRedirect();
        $this->assertNull(User::find($student2User->id));
        $this->assertNull(User::find($parentUser->id), 'Orphan parent must be deleted when last linked student is deleted');
    }

    public function test_student_edit_page_displays_bs_batches_and_updates_record(): void
    {
        $studentUser = User::factory()->create(['user_type' => 'student']);
        $sr = StudentRecord::create([
            'user_id' => $studentUser->id,
            'my_class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'adm_no' => '8301099',
            'roll_no' => 99,
            'year_admitted' => '2083',
            'session' => '2083',
        ]);

        $editResp = $this->actingAs($this->admin)->get(route('students.edit', Qs::hash($sr->id)));
        $editResp->assertStatus(200)
            ->assertSee('8301099', false)
            ->assertSee('2083', false);

        $updateResp = $this->actingAs($this->admin)->putJson(route('students.update', Qs::hash($sr->id)), [
            'name' => 'Updated BS Student',
            'gender' => 'Male',
            'address' => 'Biratnagar Ward 5',
            'nal_id' => 1,
            'state_id' => 1,
            'lga_id' => 1,
            'my_class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'year_admitted' => '2082',
            'roll_no' => 5,
        ]);

        $updateResp->assertStatus(200)->assertJson(['ok' => true]);
        $sr->refresh();
        $this->assertSame('2082', $sr->year_admitted);
        $this->assertSame(5, (int) $sr->roll_no);
    }

    public function test_admission_with_nepal_location_blank_email_and_unicode_parent_succeeds(): void
    {
        $response = $this->actingAs($this->admin)->postJson(route('students.store'), [
            'name' => 'Aarav Bastola',
            'gender' => 'Male',
            'year_admitted' => '2083',
            'my_class_id' => $this->class->id,
            'section_id' => $this->section->id,
            'address' => 'Biratnagar 4',
            'nal_id' => 1,
            'province_id' => 1,
            'district_id' => 1,
            'local_level_id' => 1,
            'email' => '',
            'bg_id' => '',
            'dorm_id' => '',
            'parent_name' => 'रमेश बास्तोला',
            'parent_email' => '',
        ]);

        $response->assertStatus(200)->assertJson(['ok' => true]);
    }
}
