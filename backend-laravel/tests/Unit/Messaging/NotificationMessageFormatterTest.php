<?php

namespace Tests\Unit\Messaging;

use App\Services\Messaging\NotificationMessageFormatter;
use Tests\TestCase;

class NotificationMessageFormatterTest extends TestCase
{
    public function test_format_includes_heading_rule_and_brand()
    {
        $formatter = new NotificationMessageFormatter();
        $message = $formatter->format(
            'AUTHENTICATION',
            $formatter->greeting('Ada'),
            [
                $formatter->field('OTP Code', '123456', '▫️', 'Code OTP'),
            ],
            'CMU-Africa',
            '🔐',
            'AUTHENTIFICATION'
        );

        $this->assertStringContainsString('*CMU-AFRICA*', $message);
        $this->assertStringContainsString('🔐 *AUTHENTIFICATION / AUTHENTICATION*', $message);
        $this->assertStringContainsString(NotificationMessageFormatter::RULE, $message);
        $this->assertStringContainsString('▫️ Code OTP / OTP Code: *123456*', $message);
        $this->assertStringContainsString('🌐 Okusoma', $message);
    }
}
