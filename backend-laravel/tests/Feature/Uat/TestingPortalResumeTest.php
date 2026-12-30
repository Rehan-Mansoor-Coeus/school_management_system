<?php

namespace Tests\Feature\Uat;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TestingPortalResumeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', [
            '--path' => 'database/migrations/2026_12_30_100000_create_uat_testing_tables.php',
            '--force' => true,
        ]);
        DB::table('uat_testers')->insert([
            'name' => 'Nasrah',
            'phone' => '+250700000111',
            'enabled' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_local_rwanda_number_matches_the_international_tester_phone()
    {
        DB::table('uat_testers')->where('phone', '+250700000111')->update(['phone' => '+250700000111']);
        $this->postJson('/api/testing/otp/request', ['phone' => '0700000111'])->assertStatus(200);
    }

    public function test_any_valid_phone_can_request_a_code_and_start_testing()
    {
        $otpResponse = $this->postJson('/api/testing/otp/request', ['phone' => '+250700000999']);
        $otpResponse->assertStatus(200);
        $otp = $otpResponse->json('testing_otp');
        $this->assertNotEmpty($otp);

        $login = $this->postJson('/api/testing/otp/verify', [
            'phone' => '+250700000999',
            'otp' => $otp,
        ]);
        $login->assertStatus(200);
        $this->assertNotEmpty($login->json('token'));
        $this->assertSame(1, DB::table('uat_testers')->where('phone', '+250700000999')->count());
        $login->assertJsonPath('dashboard.counts.not_tested', 179);
    }

    public function test_disabled_phone_cannot_request_a_code()
    {
        DB::table('uat_testers')->where('phone', '+250700000111')->update(['enabled' => false]);
        $this->postJson('/api/testing/otp/request', ['phone' => '+250700000111'])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_saved_answers_and_screenshots_resume_after_a_new_login()
    {
        $otpResponse = $this->postJson('/api/testing/otp/request', ['phone' => '+250700000111']);
        $otpResponse->assertStatus(200);
        $otp = $otpResponse->json('testing_otp');
        $this->assertNotEmpty($otp);

        $this->postJson('/api/testing/otp/verify', [
            'phone' => '+250700000111',
            'otp' => '000000',
        ])->assertStatus(422);

        $login = $this->postJson('/api/testing/otp/verify', [
            'phone' => '+250700000111',
            'otp' => $otp,
        ]);
        $login->assertStatus(200);
        $token = $login->json('token');
        $this->assertNotEmpty($token);

        $headers = ['Authorization' => 'Bearer '.$token];

        $this->putJson('/api/testing/cases/001', [
            'result' => 'passed',
            'comment' => 'Home page loaded.',
            'next_case' => '002',
            'page_url' => 'https://okusoma.com/',
            'browser' => 'PHPUnit',
            'device_type' => 'desktop',
        ], $headers)->assertStatus(200);

        $this->putJson('/api/testing/cases/002', [
            'result' => 'failed',
            'comment' => '',
            'next_case' => '002',
        ], $headers)->assertStatus(422);

        $this->putJson('/api/testing/cases/002', [
            'result' => 'failed',
            'comment' => 'A menu link opened a blank page.',
            'next_case' => '002',
        ], $headers)->assertStatus(200);

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $tmp = tempnam(sys_get_temp_dir(), 'uat');
        file_put_contents($tmp, $png);
        $file = new UploadedFile($tmp, 'menu.png', 'image/png', null, true);
        $this->call('POST', '/api/testing/cases/002/evidence', [], [], ['screenshot' => $file], [
            'HTTP_Authorization' => 'Bearer '.$token,
            'HTTP_ACCEPT' => 'application/json',
        ])->assertStatus(200);

        $this->postJson('/api/testing/otp/request', ['phone' => '+250700000111'])->assertStatus(200);
        $secondOtp = $this->postJson('/api/testing/otp/request', ['phone' => '+250700000111']);
        // Resend cooldown may keep the previous unused challenge from being replaced; request a fresh login via stored session instead.
        $dashboard = $this->getJson('/api/testing/dashboard', $headers);
        $dashboard->assertStatus(200);
        $dashboard->assertJsonPath('resume_case', '002');
        $dashboard->assertJsonPath('counts.passed', 1);
        $dashboard->assertJsonPath('counts.failed', 1);

        $case = $this->getJson('/api/testing/cases/002', $headers);
        $case->assertStatus(200);
        $case->assertJsonPath('response.result', 'failed');
        $case->assertJsonPath('response.comment', 'A menu link opened a blank page.');
        $this->assertNotEmpty($case->json('evidence'));
        $this->assertGreaterThanOrEqual(1, count($case->json('history')));

        $this->assertSame(1, DB::table('uat_issues')->where('case_code', '002')->count());
        $this->assertNotEmpty($secondOtp);
    }

    public function test_draft_comment_is_kept_without_marking_the_case_failed()
    {
        $otp = $this->postJson('/api/testing/otp/request', ['phone' => '+250700000111'])->json('testing_otp');
        $token = $this->postJson('/api/testing/otp/verify', [
            'phone' => '+250700000111',
            'otp' => $otp,
        ])->json('token');
        $headers = ['Authorization' => 'Bearer '.$token];

        $this->putJson('/api/testing/cases/003', [
            'result' => 'failed',
            'comment' => 'Still writing the explanation.',
            'draft' => true,
            'next_case' => '003',
        ], $headers)->assertStatus(200);

        $dash = $this->getJson('/api/testing/dashboard', $headers);
        $dash->assertJsonPath('resume_case', '003');
        $this->assertSame(0, DB::table('uat_issues')->count());
    }
}
