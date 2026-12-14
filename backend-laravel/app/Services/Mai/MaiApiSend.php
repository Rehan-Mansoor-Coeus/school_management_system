<?php

namespace App\Services\Mai;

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
        $last = ['success' => false, 'error' => 'Whats MAI is not linked for sending.', 'http' => 0];
        foreach ($tokens as $index => $token) {
            $last = self::post($token, $fields);
            $another = $index < count($tokens) - 1;
            if (! empty($last['success']) || ! $another || ! empty($last['uncertain'])) {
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
        $dir = base_path('public/uploads/mai-outbox');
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

        return rtrim(asset('public/uploads/mai-outbox/'.$file), '/');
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
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer '.$token,
                'Accept: application/json',
                'Content-Type: application/json',
            ],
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
            return ['success' => false, 'error' => $err, 'http' => $http];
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
            ];
        }

        return [
            'success' => true,
            'http' => $http,
            'msg_id' => is_array($decoded) && isset($decoded['data']['msgId']) ? $decoded['data']['msgId'] : null,
        ];
    }
}
