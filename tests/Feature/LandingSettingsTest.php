<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LandingSettingsTest extends TestCase
{
    use DatabaseTransactions;

    protected function getSuperAdmin(): User
    {
        return User::where('user_type', 'super_admin')->first();
    }

    protected function getStudent(): User
    {
        return User::where('user_type', 'student')->first();
    }

    public function test_super_admin_can_access_landing_settings_dashboard()
    {
        $admin = $this->getSuperAdmin();

        $response = $this->actingAs($admin)->get(route('landing_settings.index'));

        $response->assertStatus(200);
        $response->assertSee(__('Landing Page & Admissions'));
        $response->assertSee(__('Pending Inquiries'));
        $response->assertSee(__('Total Inquiries'));
        $response->assertSee(__('Entrance Results'));
        $response->assertSee(__('Admissions Status'));
    }

    public function test_super_admin_can_access_inquiries_page()
    {
        $admin = $this->getSuperAdmin();

        $response = $this->actingAs($admin)->get(route('landing_settings.inquiries'));

        $response->assertStatus(200);
    }

    public function test_super_admin_can_access_entrance_results_management()
    {
        $admin = $this->getSuperAdmin();

        $response = $this->actingAs($admin)->get(route('landing_settings.entrance_results'));

        $response->assertStatus(200);
        $response->assertSee(__('Entrance Exam Results Management'));
        $response->assertSee(__('Total Candidates'));
        $response->assertSee(__('Published Batches'));
        $response->assertSee(__('Grade Levels'));
        $response->assertSee('uploadCsvModal');
    }

    public function test_non_super_admin_cannot_access_landing_settings()
    {
        $student = $this->getStudent();

        $response = $this->actingAs($student)->get(route('landing_settings.index'));

        // SuperAdmin middleware aborts or redirects non-super-admins
        $this->assertTrue(in_array($response->getStatusCode(), [403, 302]));
    }

    public function test_super_admin_can_update_landing_settings_and_reflect_on_home()
    {
        $admin = $this->getSuperAdmin();

        $response = $this->actingAs($admin)->post(route('landing_settings.update'), [
            'admissions_open' => '0',
            'entrance_results_visible' => '1',
            'hero_title' => 'Future-Ready Learning, Rooted in Values.',
            'hero_subtitle' => 'Custom campus subtitle from landing settings.',
            'established_year' => '2052 B.S.',
            'stat_students' => '2,150+',
            'stat_students_label' => 'Enrolled Scholars Custom',
            'stat_teachers' => '110+',
            'stat_teachers_label' => 'Faculty Members Custom',
            'stat_pass_rate' => '99.4%',
            'stat_pass_rate_label' => 'Board Results Custom',
            'stat_experience' => '31+',
            'stat_experience_label' => 'Years of Excellence Custom',
            'address' => 'Itahari-5, Koshi Province',
            'phone' => '+977-25-560111',
            'system_email' => 'admissions@apexschool.edu.np',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('flash_success');

        $home = $this->get(route('landing.home'));
        $home->assertStatus(200);
        $home->assertSee('Future-Ready Learning,');
        $home->assertSee('Rooted in Values.');
        $home->assertSee('Custom campus subtitle from landing settings.');
        $home->assertSee('data-target="2150"', false);
        $home->assertSee('data-target="99.4"', false);
        $home->assertSee('Enrolled Scholars Custom');
        $home->assertSee('Faculty Members Custom');
        $home->assertSee('Board Results Custom');
        $home->assertSee('Years of Excellence Custom');
        $home->assertDontSee('Admissions open for academic session 2083/84 B.S.');
        $home->assertSee(route('admissions.results'));
    }

    public function test_super_admin_can_archive_admission_inquiry()
    {
        $admin = $this->getSuperAdmin();

        $inquiry = \App\Models\AdmissionInquiry::create([
            'full_name' => 'Test Applicant',
            'phone' => '9800000001',
            'email' => 'applicant@example.com',
            'academic_level' => 'Grade 11 Science',
            'message' => 'Interested in admission.',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->post(route('landing_settings.inquiries.status', $inquiry->id), [
            'status' => 'archived',
            'admin_notes' => 'Handled and archived.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('flash_success');
        $this->assertDatabaseHas('admission_inquiries', [
            'id' => $inquiry->id,
            'status' => 'archived',
            'admin_notes' => 'Handled and archived.',
        ]);
    }

    public function test_super_admin_can_control_all_landing_sections_and_toggle_visibility()
    {
        $admin = $this->getSuperAdmin();

        $response = $this->actingAs($admin)->post(route('landing_settings.update'), [
            'admissions_open' => '1',
            'show_metrics_section' => '1',
            'show_programs_section' => '1',
            'show_facilities_section' => '1',
            'show_leadership_section' => '1',
            'show_events_section' => '1',
            'hero_badge_text' => 'Custom Admissions Badge 2084',
            'hero_cta_primary_text' => 'Explore Custom Events',
            'hero_cta_secondary_text' => 'Apply Custom Now',
            'programs_title' => 'Custom Academic Pathways Title',
            'program_1_title' => 'Custom Montessori Wing',
            'facilities_title' => 'Custom Facilities Showcase',
            'facility_1_title' => 'Custom AI & Robotics Center',
            'leadership_title' => 'Custom Leadership Team',
            'principal_quote' => 'Custom Principal Vision Statement',
            'events_title' => 'Custom Campus Happenings',
            'landing_whatsapp' => '+977-9811111111',
            'landing_hours_sat' => 'Saturday: Open Half-Day',
            'landing_footer_bio' => 'Custom footer bio controlled by super admin.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('flash_success');

        $home = $this->get(route('landing.home'));
        $home->assertStatus(200);
        $home->assertSee('Custom Admissions Badge 2084');
        $home->assertSee('Explore Custom Events');
        $home->assertSee('Apply Custom Now');
        $home->assertSee('Custom Academic Pathways Title');
        $home->assertSee('Custom Montessori Wing');
        $home->assertSee('Custom Facilities Showcase');
        $home->assertSee('Custom AI & Robotics Center');
        $home->assertSee('Custom Leadership Team');
        $home->assertSee('Custom Principal Vision Statement');
        $home->assertSee('Custom Campus Happenings');
        $home->assertSee('+977-9811111111');
        $home->assertSee('Saturday: Open Half-Day');
        $home->assertSee('Custom footer bio controlled by super admin.');

        // Now hide sections and verify they are not rendered
        $this->actingAs($admin)->post(route('landing_settings.update'), [
            'show_metrics_section' => '0',
            'show_programs_section' => '0',
            'show_facilities_section' => '0',
            'show_leadership_section' => '0',
            'show_events_section' => '0',
        ])->assertRedirect();

        $hiddenHome = $this->get(route('landing.home'));
        $hiddenHome->assertStatus(200);
        $hiddenHome->assertDontSee('Custom Academic Pathways Title');
        $hiddenHome->assertDontSee('Custom Facilities Showcase');
        $hiddenHome->assertDontSee('Custom Leadership Team');
        $hiddenHome->assertDontSee('Custom Campus Happenings');
    }
}
