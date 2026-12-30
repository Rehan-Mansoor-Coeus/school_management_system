<?php

namespace App\Services\Uat;

use App\Services\Messaging\WhatsAppService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UatNotifier
{
    public function notify(string $status, $tester, array $case, string $detail): void
    {
        try {
            $phones = $this->adminPhones();
            if (! $phones) {
                return;
            }
            $shots = 0;
            if (! empty($case['code']) && isset($tester->id)) {
                $shots = DB::table('uat_evidence')->where('tester_id', $tester->id)->where('case_code', $case['code'])->count();
            }
            $text = "OKUSOMA TESTING ALERT\n\n"
                .'Tester — '.($tester->name ?? 'Tester')."\n"
                .'Module — '.($case['module'] ?? '')."\n"
                .'Status — '.$status."\n"
                .'Detail — '.$detail."\n"
                .'Screenshots attached — '.$shots."\n\n"
                .'View the issue through the secure administrator dashboard: https://okusoma.com/admin/testing';
            $whatsapp = app(WhatsAppService::class);
            foreach ($phones as $phone) {
                $whatsapp->sendTextMessage($phone, $text, 'text');
            }
        } catch (\Throwable $e) {
            Log::warning('UAT notification failed: '.$e->getMessage());
        }
    }

    protected function adminPhones(): array
    {
        $raw = (string) env('UAT_ADMIN_PHONES', '');
        $phones = array_filter(array_map('trim', explode(',', $raw)));
        if ($phones) {
            return $phones;
        }
        $fromUsers = DB::table('users')
            ->whereIn('email', ['admin@okusoma.com', 'admin@test.com'])
            ->whereNotNull('phone_number')
            ->pluck('phone_number')
            ->all();

        return array_values(array_filter($fromUsers));
    }
}
