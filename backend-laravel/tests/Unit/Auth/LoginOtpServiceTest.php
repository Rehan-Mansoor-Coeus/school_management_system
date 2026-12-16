<?php

namespace Tests\Unit\Auth;

use App\Services\Messaging\AuthOtpService;
use App\Services\Messaging\MessageLogService;
use App\Services\Messaging\WhatsAppService;
use App\User;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class FakeLoginOtpService extends AuthOtpService
{
    public $sentCount = 0;
    public $expectedOtp = '123456';

    protected function sendPhoneOtp(int $institutionId, string $phone, string $module, string $action, string $context): array
    {
        $this->sentCount++;

        return [
            'success' => true,
            'message' => 'OTP sent to your WhatsApp number.',
            'expires_at' => now()->addMinutes(3)->toIso8601String(),
        ];
    }

    protected function verifyPhoneOtp(int $institutionId, string $phone, string $module, string $action, string $otp): array
    {
        if (trim($otp) !== $this->expectedOtp) {
            return ['success' => false, 'message' => 'Invalid OTP.'];
        }

        return ['success' => true, 'message' => 'OTP verified.'];
    }
}

class LoginOtpServiceTest extends TestCase
{
    public function test_request_login_otp_returns_challenge_without_full_phone()
    {
        $service = $this->service();
        $user = $this->user();

        $result = $service->requestLoginOtp($user);

        $this->assertTrue($result['success']);
        $this->assertNotEmpty($result['login_challenge']);
        $this->assertSame(1, $service->sentCount);
        $this->assertStringContainsString('••••0000', $result['phone_hint']);
        $this->assertFalse(stripos(json_encode($result), '+256700000000') !== false);
    }

    public function test_verify_login_otp_returns_user_id()
    {
        $service = $this->service();
        $requested = $service->requestLoginOtp($this->user());

        $verified = $service->verifyLoginOtp($requested['login_challenge'], '123456');

        $this->assertTrue($verified['success']);
        $this->assertSame(42, $verified['user_id']);
        $this->assertNull(Cache::get('login_otp_challenge:'.$requested['login_challenge']));
    }

    public function test_wrong_otp_does_not_complete_login()
    {
        $service = $this->service();
        $requested = $service->requestLoginOtp($this->user());

        $verified = $service->verifyLoginOtp($requested['login_challenge'], '000000');

        $this->assertFalse($verified['success']);
        $this->assertArrayNotHasKey('user_id', $verified);
    }

    public function test_account_without_phone_is_flagged()
    {
        $service = $this->service();
        $user = $this->user();
        $user->phone_number = null;
        $user->additional_phone_number = null;

        $result = $service->requestLoginOtp($user);

        $this->assertTrue(! empty($result['no_phone']));
        $this->assertSame(0, $service->sentCount);
    }

    protected function service()
    {
        $whatsapp = \Mockery::mock(WhatsAppService::class);
        $whatsapp->shouldReceive('normalizePhoneNumber')->andReturnUsing(function ($phone) {
            $phone = trim((string) $phone);

            return $phone !== '' ? $phone : null;
        });

        return new FakeLoginOtpService($whatsapp, \Mockery::mock(MessageLogService::class));
    }

    protected function user()
    {
        $user = new User();
        $user->id = 42;
        $user->institution_id = 7;
        $user->phone_number = '+256700000000';
        $user->additional_phone_number = null;

        return $user;
    }
}
