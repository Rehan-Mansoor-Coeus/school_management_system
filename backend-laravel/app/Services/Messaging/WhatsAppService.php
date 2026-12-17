<?php

namespace App\Services\Messaging;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Unified WhatsApp service (Whats MAI preferred, Wasender fallback).
 * Outbound text is branded with NotificationMessageFormatter headings.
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
        if (\App\Services\Mai\MaiApiSend::enabled()) {
            return true;
        }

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

        return $this->sendTextMessage($toPhone, $message, 'otp');
    }

    public function sendTextMessage(string $toPhone, string $text, string $messageType = 'text'): array
    {
        $payload = [
            'to' => $toPhone,
            'text' => $this->ensureBrandedText($text, $messageType),
        ];
        if ($messageType === 'otp') {
            $payload['purpose'] = 'otp';
            $payload['referenceId'] = 'otp-'.bin2hex(random_bytes(8));
            $payload['expires_in'] = 600;
        }

        return $this->postMessage($payload, $messageType);
    }

    /**
     * Ensure Beyond/Okusoma-style headings when callers pass plain text.
     */
    protected function ensureBrandedText(string $text, string $messageType = 'text'): string
    {
        $text = trim($text);
        if ($text === '') {
            return $text;
        }

        $formatter = new NotificationMessageFormatter();
        if ($formatter->isBranded($text)) {
            return $text;
        }

        $headerMap = [
            'otp' => ['AUTHENTICATION', 'AUTHENTIFICATION', '🔐'],
            'account_created' => ['ACCOUNT CREATED', 'COMPTE CRÉÉ', '✅'],
            'institution_request_admin' => ['NEW INSTITUTION REQUEST', 'NOUVELLE DEMANDE D’ÉTABLISSEMENT', '📥'],
            'institution_request_approved' => ['INSTITUTION APPROVED', 'ÉTABLISSEMENT APPROUVÉ', '✅'],
            'admission_letter' => ['ADMISSION', 'ADMISSION', '🎓'],
            'rejection_letter' => ['APPLICATION UPDATE', 'MISE À JOUR DE CANDIDATURE', '📌'],
            'application_status' => ['APPLICATION STATUS', 'STATUT DE CANDIDATURE', '📥'],
            'document' => ['DOCUMENT', 'DOCUMENT', '📎'],
            'image' => ['UPDATE', 'MISE À JOUR', '📌'],
        ];

        $meta = $headerMap[$messageType] ?? ['NOTIFICATION', 'NOTIFICATION', '📌'];

        return $formatter->format($meta[0], null, [$text], null, $meta[2], $meta[1]);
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

        // Whats MAI fetches HTTPS URLs; publish a public copy instead of Wasender upload.
        if (\App\Services\Mai\MaiApiSend::enabled()) {
            $absolute = Storage::disk('public')->path($storagePath);
            $name = basename($storagePath);
            $url = \App\Services\Mai\MaiApiSend::publish($absolute, $name);
            if ($url === '') {
                $url = $this->publicUrlForStoragePath($storagePath);
            }
            if (! $url) {
                return ['success' => false, 'error' => 'Unable to publish file for Whats MAI.', 'public_url' => null];
            }

            return [
                'success' => true,
                'public_url' => $url,
                'provider_response' => null,
                'error' => null,
            ];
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
            return $this->failure('WhatsApp API is not configured. Set WHATSAPP_PROVIDER=mai and MAI_ACCESS_TOKEN in .env.', $payload['to'] ?? null);
        }

        $to = $this->normalizePhoneNumber((string) ($payload['to'] ?? ''));
        if (! $to) {
            return $this->failure('Invalid or missing phone number.', $payload['to'] ?? null);
        }

        $payload['to'] = $to;
        if (isset($payload['text']) && is_string($payload['text']) && $messageType !== 'otp') {
            // Captions on media also get branded headings when plain.
            $payload['text'] = $this->ensureBrandedText($payload['text'], $messageType);
        }

        if (\App\Services\Mai\MaiApiSend::enabled()) {
            $sent = \App\Services\Mai\MaiApiSend::send($payload);
            if (empty($sent['success'])) {
                return $this->failure(isset($sent['error']) ? $sent['error'] : 'Whats MAI did not send the message.', $to);
            }

            return [
                'success' => true,
                'status' => ! empty($sent['queued']) ? 'queued' : 'sent',
                'message_type' => $messageType,
                'error' => null,
                'phone_number' => $to,
                'provider_sid' => isset($sent['msg_id']) ? $sent['msg_id'] : null,
            ];
        }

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
