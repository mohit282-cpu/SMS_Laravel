<?php

namespace Tests\Feature;

use Tests\TestCase;

class CustomErrorPagesTest extends TestCase
{
    public function test_all_custom_error_views_render_human_friendly_messages()
    {
        $codes = ['400', '401', '403', '404', '405', '419', '422', '429', '500', '502', '503', '504'];

        foreach ($codes as $code) {
            $html = view("errors.{$code}")->render();
            $this->assertStringContainsString("Error {$code}", $html);
            $this->assertStringContainsString('What you can do:', $html);
            $this->assertStringContainsString('Try Again', $html);
        }
    }

    public function test_503_error_page_displays_custom_reason()
    {
        $reason = 'Database server is undergoing scheduled backup.';
        $html = view('errors.503', ['reason' => $reason])->render();

        $this->assertStringContainsString('Service Temporarily Unavailable', $html);
        $this->assertStringContainsString('Why this happened', $html);
        $this->assertStringContainsString($reason, $html);
    }

    public function test_error_page_urls_return_expected_status_and_content()
    {
        $codes = ['400', '401', '403', '404', '405', '419', '422', '429', '500', '502', '503', '504'];

        foreach ($codes as $code) {
            $res = $this->get("/errors/{$code}");
            $res->assertStatus((int) $code);
            $res->assertSee("Error {$code}");
        }
    }
}
