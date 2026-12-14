<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class MaiHookController extends Controller
{
    public function receive(Request $request)
    {
        $body = (string) $request->getContent();
        $signed = (string) $request->header('X-Mai-Signature', '');
        if ($signed === '') {
            $signed = (string) $request->header('X-Webhook-Signature', '');
        }
        $headerSecret = (string) $request->header('X-Webhook-Secret', '');
        $ok = false;
        foreach (['mai_webhook_secret', 'mai_webhook_secret_fallback'] as $key) {
            $secret = trim((string) config('services.whatsapp.'.$key, config('services.wasender.'.$key, '')));
            if ($secret === '') {
                continue;
            }
            $expected = 'sha256='.hash_hmac('sha256', $body, $secret);
            if (hash_equals($expected, $signed) || ($headerSecret !== '' && hash_equals($secret, $headerSecret))) {
                $ok = true;
                break;
            }
        }
        if (! $ok) {
            return response()->json(['ok' => false], 401);
        }

        return response()->json(['ok' => true]);
    }
}
