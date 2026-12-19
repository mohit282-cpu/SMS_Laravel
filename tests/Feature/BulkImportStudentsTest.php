<?php

namespace Tests\Feature;

use App\Models\MyClass;
use App\Models\Nationality;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Services\BulkImport\XlsxTemplateBuilder;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BulkImportStudentsTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected MyClass $class;
    protected Section $section;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create([
            'user_type' => 'super_admin',
        ]);

        Nationality::firstOrCreate(['name' => 'Nepalese']);
        $this->class = MyClass::create(['name' => 'Grade 1', 'class_type_id' => 1]);
        $this->section = Section::create([
            'name' => 'A',
            'my_class_id' => $this->class->id,
            'active' => 1,
        ]);
    }

    public function test_unauthorized_user_cannot_access_bulk_import(): void
    {
        $student = User::factory()->create(['user_type' => 'student']);

        $this->actingAs($student)
            ->get(route('bulk_import.index', ['type' => 'students']))
            ->assertStatus(403);
    }

    public function test_super_admin_can_view_bulk_import_and_download_xlsx_template(): void
    {
        $this->actingAs($this->superAdmin)
            ->get(route('bulk_import.index', ['type' => 'students']))
            ->assertStatus(200)
            ->assertSee('Bulk Data Import');

        $response = $this->actingAs($this->superAdmin)
            ->get(route('bulk_import.template', ['type' => 'students', 'format' => 'xlsx']));

        $response->assertStatus(200);
        $this->assertStringContainsString('students_import_template.xlsx', (string) $response->headers->get('content-disposition'));
    }

    public function test_xlsx_import_creates_valid_rows_and_reports_invalid_rows(): void
    {
        $builder = app(XlsxTemplateBuilder::class);
        $headers = ['Admission No', 'Student Name', 'Class', 'Section', 'Gender', 'Address', 'Student Email'];
        $rows = [
            ['2083-G1-101', 'Aarav Shrestha', 'Grade 1', 'A', 'Male', 'Biratnagar-4, Morang', 'aarav101@example.com'],
            ['2083-G1-102', 'Sita Rai', 'Unknown Class', 'A', 'Female', 'Dharan-2, Sunsari', 'sita102@example.com'],
        ];

        $xlsxPath = $builder->buildXlsx($headers, $rows);
        $file = new UploadedFile($xlsxPath, 'students.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $response = $this->actingAs($this->superAdmin)
            ->post(route('bulk_import.store', ['type' => 'students']), [
                'import_file' => $file,
                'duplicate_strategy' => 'skip',
                'dry_run' => '0',
            ]);

        $response->assertRedirect(route('bulk_import.index', ['type' => 'students']));
        $summary = session('bulk_import_summary');

        $this->assertNotNull($summary);
        $this->assertSame(1, $summary['created_count']);
        $this->assertSame(1, $summary['failed_count']);
        $this->assertDatabaseHas('student_records', ['adm_no' => '2083-G1-101']);
        $this->assertDatabaseMissing('student_records', ['adm_no' => '2083-G1-102']);

        @unlink($xlsxPath);
    }

    public function test_duplicate_handling_skip_and_update(): void
    {
        $builder = app(XlsxTemplateBuilder::class);
        $headers = ['Admission No', 'Student Name', 'Class', 'Section', 'Gender', 'Address'];

        // Initial import
        $xlsx1 = $builder->buildXlsx($headers, [
            ['2083-G1-201', 'Bikash Thapa', 'Grade 1', 'A', 'Male', 'Kathmandu-10'],
        ]);
        $file1 = new UploadedFile($xlsx1, 'init.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($this->superAdmin)
            ->post(route('bulk_import.store', ['type' => 'students']), [
                'import_file' => $file1,
                'duplicate_strategy' => 'skip',
                'dry_run' => '0',
            ]);

        // Re-upload with strategy = skip
        $xlsx2 = $builder->buildXlsx($headers, [
            ['2083-G1-201', 'Bikash Updated', 'Grade 1', 'A', 'Male', 'Pokhara-5'],
        ]);
        $file2 = new UploadedFile($xlsx2, 'skip.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($this->superAdmin)
            ->post(route('bulk_import.store', ['type' => 'students']), [
                'import_file' => $file2,
                'duplicate_strategy' => 'skip',
                'dry_run' => '0',
            ]);

        $summarySkip = session('bulk_import_summary');
        $this->assertSame(1, $summarySkip['skipped_count']);
        $this->assertSame(1, StudentRecord::where('adm_no', '2083-G1-201')->count());

        // Re-upload with strategy = update
        $xlsx3 = $builder->buildXlsx($headers, [
            ['2083-G1-201', 'Bikash Updated', 'Grade 1', 'A', 'Male', 'Pokhara-5'],
        ]);
        $file3 = new UploadedFile($xlsx3, 'update.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($this->superAdmin)
            ->post(route('bulk_import.store', ['type' => 'students']), [
                'import_file' => $file3,
                'duplicate_strategy' => 'update',
                'dry_run' => '0',
            ]);

        $summaryUpdate = session('bulk_import_summary');
        $this->assertSame(1, $summaryUpdate['updated_count']);
        $this->assertSame(1, StudentRecord::where('adm_no', '2083-G1-201')->count());
        $this->assertDatabaseHas('users', ['username' => '2083-G1-201', 'name' => 'Bikash Updated', 'address' => 'Pokhara-5']);

        @unlink($xlsx1);
        @unlink($xlsx2);
        @unlink($xlsx3);
    }
}
