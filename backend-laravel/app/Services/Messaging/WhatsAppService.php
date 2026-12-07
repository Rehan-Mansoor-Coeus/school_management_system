<?php

namespace App\Services\Messaging;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Unified WasenderAPI WhatsApp service for text, OTP, documents, and media.
 */
class WhatsAppService
{
    protected $baseUrl;
    protected $token;
    protected $sessionId;
    protected $appUrl;

    public function __construct()
    {
        $this->baseUrl = $this->normalizeBaseUrl((string) config('services.wasender.base_url', 'https://wasenderapi.com'));
        $this->token = (string) config('services.wasender.api_key', '');
        $this->sessionId = (string) config('services.wasender.session_id', '');
        $this->appUrl = rtrim((string) config('app.url', ''), '/');
    }

    public function isConfigured(): bool
    {
        return $this->token !== '';
    }

    public function normalizePhoneNumber(string $phone): ?string
    {
        $phone = trim($phone);
        if ($phone === '') {
            return null;
        }

        $clean = preg_replace('/[\s\-().]/', '', $phone);
        if ($clean === '') {
            return null;
        }

        if (strpos($clean, '00') === 0 && strlen($clean) > 2) {
            $clean = '+'.substr($clean, 2);
        }

        if (strpos($clean, '+') === 0) {
            $normalized = $clean;
        } elseif (ctype_digit($clean)) {
            $normalized = '+'.$clean;
        } else {
            $digits = preg_replace('/\D/', '', $clean);
            if ($digits === '') {
                return null;
            }
            $normalized = '+'.$digits;
        }

        $digitsOnly = preg_replace('/\D/', '', $normalized);
        if (strlen($digitsOnly) < 8 || strlen($digitsOnly) > 15) {
            return null;
        }

        return $normalized;
    }

    public function sendOtp(string $toPhone, string $otp, ?string $context = null): array
    {
        if (stripos((string) $context, 'ARTX') !== false) {
            return $this->failure('That request is blocked.', $toPhone);
        }

        $gate = $this->otpSendGate($toPhone, 'otp');
        if (empty($gate['ok'])) {
            return $this->failure('A code was already sent. Wait 10 minutes before asking for another.', $toPhone);
        }

        $formatter = new NotificationMessageFormatter();
        $lines = [
            $formatter->field('OTP Code', $otp, '▫️', 'Code OTP'),
            $formatter->field('Valid for', '3 minutes', '▫️', 'Valable pendant'),
        ];
        if ($context) {
            $lines[] = $context;
        }
        $lines[] = $formatter->action('Never share this code with anyone.', 'Ne partagez jamais ce code.');

        $message = $formatter->format('AUTHENTICATION', null, $lines, null, '🔐', 'AUTHENTIFICATION');

        $result = $this->sendTextMessage($toPhone, $message, 'otp');
        if (! ($result['success'] ?? false)) {
            $this->otpSendRelease($gate);

            return $result;
        }
        $this->otpSendNote($gate);

        return $result;
    }

    public function sendTextMessage(string $toPhone, string $text, string $messageType = 'text'): array
    {
        return $this->postMessage([
            'to' => $toPhone,
            'text' => $text,
        ], $messageType);
    }

    public function sendDocumentMessage(string $toPhone, string $documentUrl, ?string $text = null, ?string $fileName = null): array
    {
        $payload = [
            'to' => $toPhone,
            'documentUrl' => $documentUrl,
        ];
        if ($text) {
            $payload['text'] = $text;
        }
        if ($fileName) {
            $payload['fileName'] = $fileName;
        }

        return $this->postMessage($payload, 'document');
    }

    public function sendImageMessage(string $toPhone, string $imageUrl, ?string $text = null): array
    {
        $payload = [
            'to' => $toPhone,
            'imageUrl' => $imageUrl,
        ];
        if ($text) {
            $payload['text'] = $text;
        }

        return $this->postMessage($payload, 'image');
    }

    public function uploadLocalFile(string $storagePath, ?string $mimeType = null): array
    {
        if (! $this->isConfigured()) {
            return ['success' => false, 'error' => 'WhatsApp API is not configured.', 'public_url' => null];
        }

        if (! Storage::disk('public')->exists($storagePath)) {
            return ['success' => false, 'error' => 'Attachment file not found.', 'public_url' => null];
        }

        $mimeType = $mimeType ?: Storage::disk('public')->mimeType($storagePath) ?: 'application/octet-stream';
        $binary = Storage::disk('public')->get($storagePath);

        $response = $this->request('POST', $this->endpoint('/upload'), [
            'headers' => [
                'Content-Type' => $mimeType,
                'Accept' => 'application/json',
            ],
            'body' => $binary,
        ]);

        $payload = $response['json'] ?: ['raw' => $response['body']];

        if ($response['success'] && ! empty($payload['publicUrl'])) {
            return [
                'success' => true,
                'public_url' => $payload['publicUrl'],
                'provider_response' => json_encode($payload),
                'error' => null,
            ];
        }

        $error = $payload['message'] ?? $payload['error'] ?? $response['body'];

        return [
            'success' => false,
            'public_url' => null,
            'provider_response' => json_encode($payload),
            'error' => is_string($error) ? $error : 'Upload failed.',
        ];
    }

    public function publicUrlForStoragePath(string $storagePath): ?string
    {
        if ($this->appUrl === '') {
            return null;
        }

        return $this->appUrl.'/storage/'.ltrim($storagePath, '/');
    }

    protected function postMessage(array $payload, string $messageType = 'text'): array
    {
        if (! $this->isConfigured()) {
            return $this->failure('WhatsApp API is not configured. Set WASENDER_API_KEY in .env.', $payload['to'] ?? null);
        }

        $to = $this->normalizePhoneNumber((string) ($payload['to'] ?? ''));
        if (! $to) {
            return $this->failure('Invalid or missing phone number.', $payload['to'] ?? null);
        }

        $payload['to'] = $to;

        $response = $this->request('POST', $this->endpoint('/send-message'), [
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
            'json' => $payload,
        ]);

        $body = $response['json'] ?: ['raw' => $response['body']];

        if ($response['success'] && ($body['success'] ?? false)) {
            return [
                'success' => true,
                'status' => 'sent',
                'message_type' => $messageType,
                'error' => null,
                'phone_number' => $to,
                'provider_response' => json_encode($body),
                'provider_sid' => $body['data']['msgId'] ?? null,
            ];
        }

        $error = $body['message'] ?? $body['error'] ?? $response['body'];
        Log::warning('WhatsApp send failed', [
            'to' => $to,
            'status' => $response['status'],
            'response' => $this->sanitizeForLog($body),
        ]);

        return $this->failure(is_string($error) ? $error : 'Send failed.', $to, json_encode($body));
    }

    protected function normalizeBaseUrl(string $url): string
    {
        return rtrim(trim($url), '/');
    }

    protected function endpoint(string $suffix): string
    {
        $suffix = '/'.ltrim($suffix, '/');
        if (substr($this->baseUrl, -4) === '/api') {
            return $this->baseUrl.$suffix;
        }

        return $this->baseUrl.'/api'.$suffix;
    }

    protected function request(string $method, string $url, array $options = []): array
    {
        try {
            if (class_exists(\GuzzleHttp\Client::class)) {
                return $this->requestWithGuzzle($method, $url, $options);
            }

            return $this->requestWithCurl($method, $url, $options);
        } catch (\Throwable $e) {
            Log::error('WhatsApp request exception', [
                'method' => $method,
                'url' => preg_replace('/Bearer\s+\S+/', 'Bearer [redacted]', $url),
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'status' => 0,
                'body' => '',
                'json' => null,
            ];
        }
    }

    protected function requestWithGuzzle(string $method, string $url, array $options): array
    {
        $client = new \GuzzleHttp\Client([
            'timeout' => 60,
            'http_errors' => false,
        ]);

        $headers = array_merge([
            'Authorization' => 'Bearer '.$this->token,
        ], $options['headers'] ?? []);

        $requestOptions = ['headers' => $headers];

        if (isset($options['json'])) {
            $requestOptions['json'] = $options['json'];
        }
        if (isset($options['body'])) {
            $requestOptions['body'] = $options['body'];
        }

        $response = $client->request($method, $url, $requestOptions);
        $status = $response->getStatusCode();
        $body = (string) $response->getBody();
        $json = json_decode($body, true);

        return [
            'success' => $status >= 200 && $status < 300,
            'status' => $status,
            'body' => $body,
            'json' => is_array($json) ? $json : null,
        ];
    }

    protected function requestWithCurl(string $method, string $url, array $options): array
    {
        $headers = [
            'Authorization: Bearer '.$this->token,
        ];

        foreach ($options['headers'] ?? [] as $key => $value) {
            $headers[] = $key.': '.$value;
        }

        $body = null;
        if (isset($options['json'])) {
            $body = json_encode($options['json']);
            $headers[] = 'Content-Type: application/json';
        } elseif (isset($options['body'])) {
            $body = $options['body'];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 60,
        ]);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $responseBody = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($responseBody === false) {
            throw new \RuntimeException($curlError ?: 'cURL request failed.');
        }

        $json = json_decode($responseBody, true);

        return [
            'success' => $status >= 200 && $status < 300,
            'status' => $status,
            'body' => $responseBody,
            'json' => is_array($json) ? $json : null,
        ];
    }

    protected function sanitizeForLog($payload)
    {
        if (! is_array($payload)) {
            return $payload;
        }

        unset($payload['token'], $payload['authorization']);

        return $payload;
    }

    protected function otpSendGate($phone, $purpose)
    {
        if (stripos((string) $purpose, 'ARTX') !== false) {
            return ['ok' => false];
        }
        $digits = preg_replace('/\D/', '', (string) $phone);
        $tail = strlen($digits) >= 9 ? substr($digits, -9) : $digits;
        $limitKey = 'wa-otp-once:'.substr(sha1($tail.'|'.$purpose), 0, 20);
        $hourKey = 'wa-otp-hour:'.substr(sha1($tail), 0, 20);
        $siteKey = 'wa-otp-site';
        if ($tail === '') {
            return ['ok' => true, 'tail' => '', 'limitKey' => '', 'hourKey' => '', 'siteKey' => $siteKey, 'sent' => 0];
        }
        $sent = (int) Cache::get($hourKey, 0);
        $siteCount = (int) Cache::get($siteKey, 0);
        if ($sent >= 3 || $siteCount >= 12) {
            return ['ok' => false];
        }
        if (! Cache::add($limitKey, 1, now()->addMinutes(10))) {
            return ['ok' => false];
        }

        return ['ok' => true, 'tail' => $tail, 'limitKey' => $limitKey, 'hourKey' => $hourKey, 'siteKey' => $siteKey, 'sent' => $sent];
    }

    protected function otpSendNote(array $gate)
    {
        if (empty($gate['tail'])) {
            return;
        }
        Cache::put($gate['hourKey'], ((int) $gate['sent']) + 1, now()->addMinutes(30));
        $site = (int) Cache::get($gate['siteKey'], 0);
        Cache::put($gate['siteKey'], $site + 1, now()->addMinutes(10));
    }

    protected function otpSendRelease(array $gate)
    {
        if (! empty($gate['limitKey'])) {
            Cache::forget($gate['limitKey']);
        }
    }

    protected function failure(string $error, ?string $phone = null, ?string $providerResponse = null): array
    {
        return [
            'success' => false,
            'status' => 'failed',
            'error' => $error,
            'phone_number' => $phone,
            'provider_response' => $providerResponse,
        ];
    }
}
