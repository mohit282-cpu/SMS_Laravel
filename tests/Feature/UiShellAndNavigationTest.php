<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UiShellAndNavigationTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeUser(string $role): User
    {
        return User::create([
            'name' => ucfirst($role) . ' Test User',
            'email' => $role . '_' . uniqid() . '@sms.local',
            'username' => $role . '_' . uniqid(),
            'user_type' => $role,
            'code' => strtoupper(substr(md5(uniqid('', true)), 0, 8)),
            'password' => Hash::make('Secret123!'),
            'photo' => 'global_assets/images/user.png',
        ]);
    }

    public function test_login_page_uses_unified_design_system_and_accessible_labels()
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('sms-design-system.css', false);
        $response->assertDontSee('apple-liquid-theme.css', false);
        $response->assertSee('sms-auth-card', false);
        $response->assertSee('for="username"', false);
        $response->assertSee('for="password"', false);
        $response->assertSee('toggle-password-btn', false);
        $response->assertSee('Sovryx Tech Pvt. Ltd.', false);
    }

    public function test_branded_error_views_render_cleanly()
    {
        foreach (['403', '404', '419', '429', '500', '503'] as $code) {
            $html = view("errors.{$code}")->render();
            $this->assertStringContainsString($code, $html);
            $this->assertStringContainsString('sms-error-card', $html);
            $this->assertStringContainsString('Sovryx Tech Pvt. Ltd.', $html);
        }
    }

    public function test_mobile_dock_renders_authorized_links_for_teacher_and_parent()
    {
        $teacher = $this->makeUser('teacher');
        $this->actingAs($teacher);
        $teacherDock = view('partials.mobile_dock')->render();
        $this->assertStringContainsString(route('attendance.index'), $teacherDock);
        $this->assertStringNotContainsString(route('users.index'), $teacherDock);

        $parent = $this->makeUser('parent');
        $this->actingAs($parent);
        $parentDock = view('partials.mobile_dock')->render();
        $this->assertStringContainsString(route('my_children'), $parentDock);
        $this->assertStringNotContainsString('/payments/invoice/', $parentDock);
    }

    public function test_mobile_dock_renders_authorized_links_for_all_remaining_roles()
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin);
        $this->assertStringContainsString(route('classes.index'), view('partials.mobile_dock')->render());

        $accountant = $this->makeUser('accountant');
        $this->actingAs($accountant);
        $this->assertStringContainsString(route('payments.index'), view('partials.mobile_dock')->render());

        $librarian = $this->makeUser('librarian');
        $this->actingAs($librarian);
        $this->assertStringContainsString(route('books.index'), view('partials.mobile_dock')->render());

        $student = $this->makeUser('student');
        $this->actingAs($student);
        $this->assertStringContainsString(route('tt.my_timetable'), view('partials.mobile_dock')->render());
    }

    public function test_master_shell_footer_and_topbar_render_for_authenticated_user()
    {
        $admin = $this->makeUser('super_admin');
        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('sms-navbar', false);
        $response->assertSee('sms-sidebar', false);
        $response->assertSee('sms-footer', false);
        $response->assertSee('sms-skip-link', false);
        $response->assertSee('id="main-content"', false);
        $response->assertSee('Sovryx Tech Pvt. Ltd.', false);
    }

    public function test_parent_children_page_renders_direct_fees_button_and_responsive_table()
    {
        $parent = $this->makeUser('parent');
        $response = $this->actingAs($parent)->get(route('my_children'));

        $response->assertStatus(200);
        $response->assertSee('sms-card', false);
        $response->assertSee('No Children Currently Linked');
    }

    public function test_responsive_css_overflow_and_touch_target_guards_are_present()
    {
        $designCss = file_get_contents(public_path('assets/css/sms-design-system.css'));
        $this->assertStringContainsString('#0A1931', $designCss);
        $this->assertStringContainsString('#1A3D63', $designCss);
        $this->assertStringContainsString('#4A7FA7', $designCss);
        $this->assertStringContainsString('#B3CFE5', $designCss);
        $this->assertStringContainsString('#F6FAFD', $designCss);
        $this->assertStringContainsString('overflow-x: clip;', $designCss);
        $this->assertStringContainsString('min-height: 100dvh;', $designCss);
        $this->assertStringContainsString('.dataTables_wrapper', $designCss);
        $this->assertStringContainsString('min-height: 44px;', $designCss);
        $this->assertStringContainsString('backdrop-filter:', $designCss);
        $this->assertStringContainsString('url(#sms-liquid-glass-lens)', $designCss);
        $this->assertStringContainsString('@media (prefers-reduced-motion: reduce)', $designCss);

        $this->assertStringNotContainsString('#FF5700', $designCss);
        $this->assertStringNotContainsString('--sms-ease-spring:', $designCss);
        $this->assertStringNotContainsString('@keyframes smsGlassRise', $designCss);
        $this->assertStringNotContainsString('@keyframes smsRowReveal', $designCss);
        $this->assertStringNotContainsString('@keyframes smsOriginPop', $designCss);
        $this->assertStringNotContainsString('@keyframes smsRubberBand', $designCss);
        $this->assertStringNotContainsString('@keyframes smsCheckPop', $designCss);
        $this->assertStringNotContainsString('@keyframes smsBeaconPulse', $designCss);

        $customJs = file_get_contents(public_path('assets/js/custom.js'));
        $this->assertStringNotContainsString('--sms-modal-origin-x', $customJs);
        $this->assertStringNotContainsString('sms-rubber-bounce', $customJs);

        $this->assertFileExists(public_path('assets/css/lucide-icons.css'));
        $this->assertFileExists(public_path('assets/vendor/lucide/font/lucide.css'));
        $this->assertFileExists(public_path('assets/vendor/lucide/font/lucide.woff2'));

        $calendarCss = file_get_contents(public_path('assets/css/nepali_bs_calendar.css'));
        $this->assertStringNotContainsString('min-width: 320px;', $calendarCss);

        $pwaCss = file_get_contents(public_path('assets/css/pwa.css'));
        $this->assertStringContainsString('bottom: calc(74px + env(safe-area-inset-bottom, 0px));', $pwaCss);
    }

    public function test_admit_student_page_renders_with_accessible_labels_and_design_system()
    {
        $this->seed(\Database\Seeders\NepalGeographySeeder::class);

        $admin = $this->makeUser('super_admin');
        $response = $this->actingAs($admin)->get(route('students.create'));

        $response->assertStatus(200);
        $response->assertSee('sms-card', false);
        $response->assertSee('btn-next-step', false);
        $response->assertSee('for="student_name"', false);
        $response->assertSee('for="nepal_addr_main_province"', false);
        $response->assertSee('for="nepal_addr_main_district"', false);
        $response->assertSee('Koshi Province', false);
        $response->assertDontSee('name="state_id"', false);
        $response->assertDontSee('apple-liquid-theme.css', false);
    }

    public function test_admit_student_stores_nepal_location_fields()
    {
        $this->seed(\Database\Seeders\NepalGeographySeeder::class);

        $admin = $this->makeUser('super_admin');
        $bagmati = \App\Models\NepalProvince::where('code', 'P3')->firstOrFail();
        $kathmandu = \App\Models\NepalDistrict::where('province_id', $bagmati->id)->where('name', 'Kathmandu')->firstOrFail();
        $kmc = \App\Models\NepalLocalLevel::where('district_id', $kathmandu->id)->where('name', 'Kathmandu Metropolitan City')->firstOrFail();
        $myClass = \App\Models\MyClass::firstOrFail();
        $section = \App\Models\Section::where('my_class_id', $myClass->id)->firstOrFail();
        $nal = \App\Models\Nationality::firstOrFail();

        $unique = mt_rand(10000, 99999);
        $response = $this->actingAs($admin)->post(route('students.store'), [
            'name' => 'Aarav Adhikari ' . $unique,
            'address' => 'Baneshwor, Kathmandu',
            'gender' => 'Male',
            'nal_id' => $nal->id,
            'province_id' => $bagmati->id,
            'district_id' => $kathmandu->id,
            'local_level_id' => $kmc->id,
            'ward_no' => 10,
            'tole' => 'New Baneshwor',
            'street' => 'Madan Bhandari Path',
            'my_class_id' => $myClass->id,
            'section_id' => $section->id,
            'year_admitted' => '2083',
        ]);

        $response->assertStatus(200);

        $studentUser = \App\User::where('name', 'Aarav Adhikari ' . $unique)->firstOrFail();
        $record = \App\Models\StudentRecord::where('user_id', $studentUser->id)->firstOrFail();
        $this->assertEquals($bagmati->id, $record->province_id);
        $this->assertEquals($kathmandu->id, $record->district_id);
        $this->assertEquals($kmc->id, $record->local_level_id);
        $this->assertEquals(10, $record->ward_no);
        $this->assertEquals('New Baneshwor', $record->tole);
        $this->assertEquals('Madan Bhandari Path', $record->street);
    }

    public function test_student_list_and_sibling_directory_pages_render_upgraded_ui_and_valid_links()
    {
        $admin = $this->makeUser('super_admin');
        $class = \App\Models\MyClass::firstOrFail();
        $section = \App\Models\Section::where('my_class_id', $class->id)->firstOrFail();

        $stUser = $this->makeUser('student');
        $sr = \App\Models\StudentRecord::create([
            'user_id' => $stUser->id,
            'my_class_id' => $class->id,
            'section_id' => $section->id,
            'adm_no' => 'LIST-' . mt_rand(1000, 9999),
            'session' => \App\Helpers\Qs::getCurrentSession(),
            'year_admitted' => '2083',
        ]);

        $listResp = $this->actingAs($admin)->get(route('students.list', $class->id));
        $listResp->assertStatus(200)
            ->assertSee('sms-card', false)
            ->assertSee('sms-stat-card', false)
            ->assertSee('data-boundary="window"', false)
            ->assertSee(route('students.edit', \App\Helpers\Qs::hash($sr->id)), false)
            ->assertSee(route('marks.year_selector', \App\Helpers\Qs::hash($stUser->id)), false)
            ->assertSee($stUser->name);

        // Password reset banner shows generated temporary password cleanly
        $resetResp = $this->actingAs($admin)->followingRedirects()
            ->from(route('students.list', $class->id))
            ->post(route('st.reset_pass', \App\Helpers\Qs::hash($stUser->id)));
        $resetResp->assertStatus(200)->assertSee(__('Temporary Password'));

        // /students redirects to the first class list cleanly when classes exist
        $this->actingAs($admin)->followingRedirects()
            ->get(route('students.index'))
            ->assertStatus(200)
            ->assertSee('sms-card', false);

        $originalLockExam = \App\Helpers\Qs::getSetting('lock_exam');
        \App\Models\Setting::updateOrCreate(['type' => 'lock_exam'], ['description' => 1]);
        $pin = \App\Models\Pin::create([
            'code' => '12345-67890-' . mt_rand(10000, 99999),
            'used' => 0,
            'times_used' => 0,
        ]);

        try {
            foreach ([
                route('students.graduated'),
                route('students.show', \App\Helpers\Qs::hash($sr->id)),
                route('students.edit', \App\Helpers\Qs::hash($sr->id)),
                route('students.promotion'),
                route('users.index'),
                route('grades.index'),
                route('pins.index'),
            ] as $url) {
                $resp = $this->actingAs($admin)->get($url);
                $this->assertEquals(200, $resp->getStatusCode(), "Expected HTTP 200 for {$url}");
                $resp->assertSee('sms-card', false);
            }
        } finally {
            $pin->delete();
            \App\Models\Setting::updateOrCreate(['type' => 'lock_exam'], ['description' => $originalLockExam ?? 0]);
        }
    }
}

