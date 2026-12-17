<?php

namespace App\Services\Mai;

/**
 * Whats MAI HTTP client (Beyond pattern).
 * POST https://whatsmai.com/api/send-message with session Bearer key.
 * Primary first; backup only if primary fails; hold=0 so a failed send is not queued.
 */
class MaiApiSend
{
    public static function enabled()
    {
        $provider = strtolower(trim((string) self::config('provider', 'wasender')));

        return $provider === 'mai' && self::tokens() !== [];
    }

    public static function tokens()
    {
        $tokens = [];
        foreach (['mai_access_token', 'mai_access_token_fallback'] as $key) {
            $token = trim((string) self::config($key, ''));
            if (preg_match('/^[a-f0-9]{64}$/', $token) && ! in_array($token, $tokens, true)) {
                $tokens[] = $token;
            }
        }

        return $tokens;
    }

    public static function send(array $fields)
    {
        $tokens = self::tokens();
        if ($tokens === []) {
            return ['success' => false, 'error' => 'Whats MAI is not linked for sending.', 'http' => 0];
        }

        $fields = self::normalizeFields($fields);
        $last = ['success' => false, 'error' => 'Whats MAI is not linked for sending.', 'http' => 0];
        $count = count($tokens);

        foreach ($tokens as $index => $token) {
            $attempt = $fields;
            $another = $index < $count - 1;
            // Primary with backup available, and every backup attempt: do not queue.
            if ($another || $index > 0) {
                $attempt['hold'] = 0;
            }

            $last = self::post($token, $attempt);

            if (self::delivered($last)) {
                return $last;
            }
            // Queued on this line means the API kept it — do not also send from backup.
            if (! empty($last['success']) && self::queued($last)) {
                return $last;
            }
            if (! $another || ! self::shouldFallback($last)) {
                return $last;
            }
        }

        return $last;
    }

    public static function publish($path, $name)
    {
        $path = (string) $path;
        if (preg_match('#^https://#i', $path)) {
            return $path;
        }
        if (! is_file($path)) {
            return '';
        }
        // Serve via /storage/... (nginx alias already points at storage/app/public).
        $dir = storage_path('app/public/mai-outbox');
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            return '';
        }
        $ext = strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
        $ext = preg_replace('/[^a-z0-9]/', '', $ext);
        $file = bin2hex(random_bytes(16)).($ext !== '' ? '.'.$ext : '');
        if (! @copy($path, $dir.'/'.$file)) {
            return '';
        }
        @chmod($dir.'/'.$file, 0644);

        return rtrim((string) config('app.url'), '/').'/storage/mai-outbox/'.$file;
    }

    protected static function normalizeFields(array $fields)
    {
        if (isset($fields['text']) && is_string($fields['text']) && function_exists('mb_substr')) {
            $fields['text'] = mb_substr($fields['text'], 0, 1000);
        } elseif (isset($fields['text']) && is_string($fields['text'])) {
            $fields['text'] = substr($fields['text'], 0, 1000);
        }

        if (isset($fields['message']) && ! isset($fields['text'])) {
            $fields['text'] = $fields['message'];
            unset($fields['message']);
        }

        return $fields;
    }

    protected static function delivered(array $result)
    {
        if (empty($result['success']) || ! empty($result['uncertain']) || ! empty($result['queued'])) {
            return false;
        }

        return ! self::queued($result);
    }

    protected static function queued(array $result)
    {
        $decoded = isset($result['decoded']) && is_array($result['decoded']) ? $result['decoded'] : [];
        $data = isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : [];
        $status = isset($data['status']) ? strtolower((string) $data['status']) : '';

        return $status === 'queued' || ! empty($decoded['queued']) || ! empty($data['queued']) || ! empty($result['queued']);
    }

    protected static function shouldFallback(array $result)
    {
        if (! empty($result['uncertain'])) {
            return false;
        }
        $error = strtolower((string) (isset($result['error']) ? $result['error'] : ''));
        if (strpos($error, 'not confirmed') !== false || strpos($error, 'was not sent again') !== false) {
            return false;
        }

        return true;
    }

    protected static function config($key, $default = '')
    {
        foreach (['services.whatsapp.', 'services.wasender.', 'services.mai.'] as $prefix) {
            $value = config($prefix.$key);
            if ($value !== null && $value !== '') {
                return $value;
            }
        }

        return $default;
    }

    protected static function post($token, array $fields)
    {
        $url = trim((string) self::config('mai_api_url', 'https://whatsmai.com/api/send-message'));
        if ($url === '') {
            $url = 'https://whatsmai.com/api/send-message';
        }

        $headers = [
            'Authorization: Bearer '.$token,
            'Accept: application/json',
            'Content-Type: application/json',
        ];

        $idempotency = isset($fields['idempotency_key']) ? (string) $fields['idempotency_key'] : '';
        unset($fields['idempotency_key']);
        if ($idempotency === '') {
            $to = isset($fields['to']) ? (string) $fields['to'] : '';
            $text = isset($fields['text']) ? (string) $fields['text'] : '';
            $mark = isset($fields['documentUrl']) ? (string) $fields['documentUrl'] : (isset($fields['imageUrl']) ? (string) $fields['imageUrl'] : '');
            $idempotency = 'api-'.sha1($token.'|'.$to.'|'.$text.'|'.$mark.'|'.date('YmdHi'));
        }
        $headers[] = 'Idempotency-Key: '.$idempotency;

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => json_encode($fields),
            CURLOPT_CONNECTTIMEOUT => 12,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($err) {
            return ['success' => false, 'error' => $err, 'http' => $http, 'decoded' => null];
        }

        $decoded = json_decode($body, true);
        $apiSuccess = is_array($decoded) && isset($decoded['success']) ? $decoded['success'] : null;
        $apiMessage = is_array($decoded)
            ? (string) (isset($decoded['message']) ? $decoded['message'] : (isset($decoded['error']) ? $decoded['error'] : ''))
            : '';

        if ($http >= 400 || $apiSuccess === false) {
            return [
                'success' => false,
                'uncertain' => $http === 202,
                'error' => $apiMessage !== '' ? $apiMessage : ('HTTP '.$http),
                'http' => $http,
                'decoded' => is_array($decoded) ? $decoded : null,
            ];
        }

        $queued = false;
        if (is_array($decoded) && isset($decoded['data']['status'])) {
            $queued = strtolower((string) $decoded['data']['status']) === 'queued';
        }

        return [
            'success' => true,
            'http' => $http,
            'queued' => $queued,
            'msg_id' => is_array($decoded) && isset($decoded['data']['msgId']) ? $decoded['data']['msgId'] : null,
            'decoded' => is_array($decoded) ? $decoded : null,
        ];
    }
}
