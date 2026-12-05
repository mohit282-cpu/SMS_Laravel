<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ExamCreationSafetyTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('user_type', 'super_admin')->first()
            ?: User::factory()->create(['user_type' => 'super_admin']);
    }

    public function test_admin_can_create_exam_without_nullable_column_crash_and_create_multiple_in_same_term(): void
    {
        $this->actingAs($this->admin)->get(route('exams.index'))->assertStatus(200);

        $firstResp = $this->actingAs($this->admin)->post(route('exams.store'), [
            'name' => 'Unit Test I Safety Check',
            'term' => 1,
            'exam_type' => '',
            'status' => '',
            'start_date_bs' => '2083-05-10',
            'end_date_bs' => '2083-05-15',
        ]);

        $firstResp->assertRedirect()->assertSessionHas('flash_success');

        $secondResp = $this->actingAs($this->admin)->post(route('exams.store'), [
            'name' => 'First Terminal Exam Safety Check',
            'term' => 1,
            'exam_type' => 'first_terminal',
            'status' => 'published',
        ]);

        $secondResp->assertRedirect()->assertSessionHas('flash_success');

        $this->assertSame(
            2,
            Exam::whereIn('name', ['Unit Test I Safety Check', 'First Terminal Exam Safety Check'])->count()
        );
    }

    public function test_duplicate_exam_name_in_same_session_returns_flash_error_not_500(): void
    {
        $this->actingAs($this->admin)->post(route('exams.store'), [
            'name' => 'Duplicate Exam Check 2083',
            'term' => 2,
        ])->assertRedirect();

        $dupResp = $this->actingAs($this->admin)->post(route('exams.store'), [
            'name' => 'Duplicate Exam Check 2083',
            'term' => 2,
        ]);

        $dupResp->assertRedirect()->assertSessionHas('flash_danger');
    }
}
