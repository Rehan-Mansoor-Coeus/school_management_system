<?php

namespace App\Services\Uat;

use App\Services\Messaging\WhatsAppService;
use App\Support\PhoneNumberGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UatAuthService
{
    const OTP_TTL = 300;
    const RESEND_SECONDS = 45;
    const MAX_ATTEMPTS = 5;
    const SESSION_DAYS = 14;

    public function requestOtp(string $phone): array
    {
        $phone = $this->canonicalPhone($phone);
        if (! $this->validPhone($phone)) {
            return ['success' => false, 'message' => 'Enter a valid phone number.'];
        }
        $tester = $this->findTester($phone);
        if ($tester && ! $tester->enabled) {
            return ['success' => false, 'message' => 'Testing access for this phone number is disabled.'];
        }

        $key = $this->otpKey($phone);
        $existing = Cache::get($key);
        if ($existing && ! empty($existing['sent_at']) && (time() - (int) $existing['sent_at']) < self::RESEND_SECONDS) {
            return [
                'success' => true,
                'resent' => false,
                'message' => 'A code was already sent. Please wait before requesting another.',
                'phone_hint' => $this->mask($phone),
            ];
        }

        $otp = (string) random_int(100000, 999999);
        try {
            $send = app(WhatsAppService::class)->sendOtp($phone, $otp, 'Okusoma testing portal');
        } catch (\Throwable $e) {
            $send = ['success' => false, 'error' => 'The WhatsApp code could not be sent.'];
        }
        if (! ($send['success'] ?? false) && ! app()->environment('testing')) {
            return ['success' => false, 'message' => $send['error'] ?? 'The WhatsApp code could not be sent.'];
        }

        Cache::put($key, [
            'otp' => $otp,
            'attempts' => 0,
            'sent_at' => time(),
            'tester_id' => $tester ? $tester->id : null,
        ], now()->addSeconds(self::OTP_TTL));

        $payload = [
            'success' => true,
            'resent' => true,
            'message' => 'A verification code was sent to WhatsApp '.$this->mask($phone).'.',
            'phone_hint' => $this->mask($phone),
        ];
        if (app()->environment('testing')) {
            $payload['testing_otp'] = $otp;
        }

        return $payload;
    }

    public function verifyOtp(string $phone, string $otp, Request $request): array
    {
        $phone = $this->canonicalPhone($phone);
        if (! $this->validPhone($phone)) {
            return ['success' => false, 'message' => 'Enter a valid phone number.'];
        }
        $tester = $this->findTester($phone);
        if ($tester && ! $tester->enabled) {
            return ['success' => false, 'message' => 'Testing access for this phone number is disabled.'];
        }

        $key = $this->otpKey($phone);
        $challenge = Cache::get($key);
        if (! $challenge) {
            return ['success' => false, 'message' => 'The code has expired. Request a new one.'];
        }
        if ((int) $challenge['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget($key);

            return ['success' => false, 'message' => 'Too many incorrect attempts. Request a new code.'];
        }
        if (trim($otp) !== (string) $challenge['otp']) {
            $challenge['attempts'] = (int) $challenge['attempts'] + 1;
            Cache::put($key, $challenge, now()->addSeconds(self::OTP_TTL));

            return ['success' => false, 'message' => 'Invalid code.'];
        }

        Cache::forget($key);
        if (! $tester) {
            $tester = $this->createTester($phone);
        }
        $token = Str::random(60);
        DB::table('uat_sessions')->insert([
            'tester_id' => $tester->id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays(self::SESSION_DAYS),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('uat_testers')->where('id', $tester->id)->update([
            'last_seen_at' => now(),
            'started_at' => $tester->started_at ?: now(),
            'updated_at' => now(),
        ]);

        return ['success' => true, 'token' => $token, 'tester_id' => (int) $tester->id];
    }

    public function testerFromRequest(Request $request)
    {
        $header = (string) $request->header('Authorization', '');
        if (stripos($header, 'Bearer ') !== 0) {
            return null;
        }
        $token = trim(substr($header, 7));
        if ($token === '') {
            return null;
        }
        $session = DB::table('uat_sessions')
            ->where('token_hash', hash('sha256', $token))
            ->where('expires_at', '>', now())
            ->first();
        if (! $session) {
            return null;
        }
        $tester = DB::table('uat_testers')->where('id', $session->tester_id)->where('enabled', true)->first();
        if (! $tester) {
            return null;
        }
        DB::table('uat_sessions')->where('id', $session->id)->update([
            'expires_at' => now()->addDays(self::SESSION_DAYS),
            'updated_at' => now(),
        ]);
        DB::table('uat_testers')->where('id', $tester->id)->update(['last_seen_at' => now()]);

        return $tester;
    }

    public function findEnabledTester(?string $phone)
    {
        $tester = $this->findTester($phone);

        return ($tester && $tester->enabled) ? $tester : null;
    }

    public function findTester(?string $phone)
    {
        if (! $phone) {
            return null;
        }
        $phone = $this->canonicalPhone($phone);
        $variants = PhoneNumberGuard::variants($phone);
        $tester = DB::table('uat_testers')->whereIn('phone', $variants)->first();
        if ($tester) {
            return $tester;
        }

        $tail = $this->phoneTail($phone);
        if ($tail === '') {
            return null;
        }
        foreach (DB::table('uat_testers')->get() as $row) {
            if ($this->phoneTail($row->phone) === $tail) {
                return $row;
            }
        }

        return null;
    }

    protected function createTester(string $phone)
    {
        $existing = $this->findTester($phone);
        if ($existing) {
            return $existing;
        }
        $id = DB::table('uat_testers')->insertGetId([
            'name' => $this->displayName($phone),
            'phone' => $phone,
            'enabled' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('uat_testers')->where('id', $id)->first();
    }

    protected function displayName(string $phone): string
    {
        $tail = $this->phoneTail($phone);
        if ($tail !== '' && \Illuminate\Support\Facades\Schema::hasTable('users')) {
            $user = DB::table('users')
                ->where(function ($query) use ($phone, $tail) {
                    $query->where('phone_number', $phone)
                        ->orWhere('phone_number', 'like', '%'.$tail);
                })
                ->orderBy('id')
                ->first();
            if ($user && trim((string) $user->name) !== '') {
                return trim((string) $user->name);
            }
        }

        return 'Tester '.$this->mask($phone);
    }

    protected function validPhone(string $phone): bool
    {
        $digits = preg_replace('/\D+/', '', $phone);

        return strlen($digits) >= 8 && strlen($digits) <= 15;
    }

    public function canonicalPhone(string $phone): string
    {
        $normalized = PhoneNumberGuard::normalize($phone) ?: $phone;
        $digits = preg_replace('/\D+/', '', $normalized);
        if (strlen($digits) === 10 && strpos($digits, '07') === 0) {
            return '+250'.substr($digits, 1);
        }
        if (strlen($digits) === 9 && strpos($digits, '7') === 0) {
            return '+250'.$digits;
        }

        return $normalized;
    }

    protected function phoneTail(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        return strlen($digits) >= 9 ? substr($digits, -9) : $digits;
    }

    protected function otpKey(string $phone): string
    {
        return 'uat_otp:'.sha1($phone);
    }

    protected function mask(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        return '••••'.substr($digits, -4);
    }
}
