<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class NepaliLocalizationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_ne_json_is_valid_complete_and_preserves_placeholders(): void
    {
        $nePath = resource_path('lang/ne.json');
        $this->assertFileExists($nePath);

        $ne = json_decode(file_get_contents($nePath), true);
        $this->assertSame(JSON_ERROR_NONE, json_last_error(), 'resources/lang/ne.json must be valid JSON.');
        $this->assertIsArray($ne);
        $this->assertGreaterThan(3000, count($ne));

        foreach ($ne as $key => $translation) {
            $this->assertNotSame('', trim((string) $translation), "Empty translation for key: {$key}");
            if (preg_match_all('/:[a-zA-Z_][a-zA-Z0-9_]*/', (string) $key, $matches)) {
                foreach ($matches[0] as $placeholder) {
                    $this->assertStringContainsString(
                        $placeholder,
                        (string) $translation,
                        "Missing placeholder {$placeholder} in Nepali translation for: {$key}"
                    );
                }
            }
        }
    }

    public function test_locale_switcher_persists_in_session_and_for_authenticated_user(): void
    {
        $response = $this->from('/login')->get(route('set_locale', 'ne'));
        $response->assertRedirect('/login');
        $response->assertSessionHas('locale', 'ne');

        $loginNe = $this->withSession(['locale' => 'ne'])->get('/login');
        $loginNe->assertStatus(200);
        $loginNe->assertSee('<html lang="ne">', false);
        $loginNe->assertSee('साइन इन गर्नुहोस्');

        $admin = User::create([
            'name' => 'Nepali Test Admin',
            'email' => 'ne_admin_' . uniqid() . '@sms.local',
            'username' => 'ne_admin_' . uniqid(),
            'user_type' => 'super_admin',
            'code' => strtoupper(substr(md5(uniqid('', true)), 0, 8)),
            'password' => bcrypt('Secret123!'),
            'photo' => 'global_assets/images/user.png',
            'locale' => 'en',
        ]);

        try {
            $this->actingAs($admin)->from(route('dashboard'))->get(route('set_locale', 'ne'))
                ->assertRedirect(route('dashboard'))
                ->assertSessionHas('locale', 'ne');

            $this->assertSame('ne', $admin->fresh()->locale);

            $this->actingAs($admin)->from(route('dashboard'))->get(route('set_locale', 'en'))
                ->assertRedirect(route('dashboard'))
                ->assertSessionHas('locale', 'en');

            $this->assertSame('en', $admin->fresh()->locale);
        } finally {
            $admin->delete();
        }
    }

    public function test_landing_pages_remain_single_language_without_language_switcher(): void
    {
        foreach ([
            route('landing.home'),
            route('landing.about'),
            route('landing.events'),
            route('landing.contact'),
            route('admissions.results'),
        ] as $url) {
            $res = $this->withSession(['locale' => 'ne'])->get($url);
            $res->assertStatus(200);
            $res->assertSee('<html lang="en">', false);
            $res->assertDontSee('lang-switch-pill', false);
        }

        $loginRes = $this->withSession(['locale' => 'ne'])->get(route('login'));
        $loginRes->assertStatus(200);
        $loginRes->assertSee('<html lang="ne">', false);
        $loginRes->assertSee('साइन इन गर्नुहोस्');
    }

    public function test_authenticated_portal_pages_render_in_nepali_when_locale_is_ne(): void
    {
        $admin = User::create([
            'name' => 'Nepali Portal Test Admin',
            'email' => 'ne_portal_' . uniqid() . '@sms.local',
            'username' => 'ne_portal_' . uniqid(),
            'user_type' => 'super_admin',
            'code' => strtoupper(substr(md5(uniqid('', true)), 0, 8)),
            'password' => bcrypt('Secret123!'),
            'photo' => 'global_assets/images/user.png',
            'locale' => 'ne',
        ]);

        try {
            foreach ([
                route('dashboard') => 'मेरो ड्यासबोर्ड',
                route('students.create') => 'विद्यार्थी भर्ना र दर्ता फारम',
                route('exams.index') => 'परीक्षा र मूल्याङ्कन व्यवस्थापन',
                route('subjects.index') => 'विषय र पाठ्यक्रम व्यवस्थापन',
                route('academic_years.index') => 'शैक्षिक वर्ष (वि.सं.) र सत्रहरू',
            ] as $url => $expectedNepali) {
                $res = $this->actingAs($admin)->withSession(['locale' => 'ne'])->get($url);
                $res->assertStatus(200);
                $res->assertSee('<html lang="ne">', false);
                $res->assertSee($expectedNepali);
            }
        } finally {
            $admin->delete();
        }
    }
}
