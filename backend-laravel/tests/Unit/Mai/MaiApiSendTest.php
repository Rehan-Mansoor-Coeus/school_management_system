<?php

namespace Tests\Unit\Mai;

use App\Services\Mai\MaiApiSend;
use Tests\TestCase;

class MaiApiSendTest extends TestCase
{
    public function test_disabled_without_mai_provider()
    {
        config([
            'services.whatsapp.provider' => 'wasender',
            'services.whatsapp.mai_access_token' => str_repeat('a', 64),
            'services.wasender.provider' => 'wasender',
            'services.wasender.mai_access_token' => str_repeat('a', 64),
        ]);

        $this->assertFalse(MaiApiSend::enabled());
    }

    public function test_enabled_with_mai_provider_and_token()
    {
        config([
            'services.whatsapp.provider' => 'mai',
            'services.whatsapp.mai_access_token' => str_repeat('b', 64),
            'services.wasender.provider' => 'mai',
            'services.wasender.mai_access_token' => str_repeat('b', 64),
        ]);

        $this->assertTrue(MaiApiSend::enabled());
        $this->assertCount(1, MaiApiSend::tokens());
    }

    public function test_rejects_non_hex_tokens()
    {
        config([
            'services.whatsapp.provider' => 'mai',
            'services.whatsapp.mai_access_token' => 'not-a-valid-token',
            'services.wasender.provider' => 'mai',
            'services.wasender.mai_access_token' => 'not-a-valid-token',
        ]);

        $this->assertFalse(MaiApiSend::enabled());
        $this->assertSame([], MaiApiSend::tokens());
    }
}
