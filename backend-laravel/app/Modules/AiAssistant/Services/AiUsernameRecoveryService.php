<?php

namespace App\Modules\AiAssistant\Services;

use Illuminate\Support\Facades\Cache;

class AiUsernameRecoveryService
{
    const CACHE_PREFIX = 'ai_username_recovery:';
    const LOOKUP_PREFIX = 'ai_username_lookup:';

    public function tryHandle(AiRequestContext $ctx, $conversation, $message)
    {
        $message = trim((string) $message);
        if ($message === '') {
            return null;
        }

        if ($ctx->isAuthenticated()) {
            return $this->handleAuthenticated($ctx, $message);
        }

        $cacheKey = $conversation && $conversation->id
            ? self::CACHE_PREFIX.$conversation->id
            : null;
        $pending = $cacheKey ? Cache::get($cacheKey) : null;
        $identifier = $this->extractIdentifier($message);
        $wantsUsername = $this->asksForUsername($message);
        $inRecovery = is_array($pending) && ! empty($pending['step']);

        if ($identifier && ($wantsUsername || $inRecovery || $this->recentlyAskedForIdentifier($conversation))) {
            return $this->lookupUsername($identifier, $conversation, $cacheKey);
        }

        if ($wantsUsername) {
            return $this->askForIdentifier($cacheKey);
        }

        return null;
    }

    public function forget($conversation)
    {
        if ($conversation && $conversation->id) {
            Cache::forget(self::CACHE_PREFIX.$conversation->id);
            Cache::forget(self::LOOKUP_PREFIX.$conversation->id);
        }
    }

    protected function handleAuthenticated(AiRequestContext $ctx, $message)
    {
        if (! $this->asksForUsername($message)) {
            return null;
        }

        $account = app(AiDataAccessService::class)->currentAccount($ctx);
        $username = ! empty($account['username']) ? $account['username'] : 'not set';
        $email = ! empty($account['email']) ? $account['email'] : 'not set';

        return [
            'reply' => 'Your Okusoma username is '.$username.'. You can also sign in with '.$email.'.',
            'sources' => [],
            'actions' => [],
            'escalate' => false,
        ];
    }

    protected function askForIdentifier($cacheKey)
    {
        if ($cacheKey) {
            Cache::put($cacheKey, ['step' => 'awaiting_identifier'], now()->addMinutes(15));
        }

        return [
            'reply' => 'Reply with the WhatsApp number on your Okusoma account and I will show your username. Sign-in still needs your password and a WhatsApp OTP. I never ask for your password in chat.',
            'sources' => [],
            'actions' => [
                ['label' => 'Sign in', 'href' => '/admin'],
                ['label' => 'Forgot password', 'href' => '/forgot-password'],
            ],
            'escalate' => false,
        ];
    }

    protected function lookupUsername($identifier, $conversation, $cacheKey)
    {
        if ($conversation && $conversation->id && $this->tooManyLookups($conversation->id)) {
            return [
                'reply' => 'Too many username lookups in a short time. Wait a few minutes, or sign in at /admin.',
                'sources' => [],
                'actions' => [['label' => 'Sign in', 'href' => '/admin']],
                'escalate' => false,
            ];
        }

        $result = app(AiDataAccessService::class)->recoverUsername($identifier);
        if ($cacheKey) {
            Cache::forget($cacheKey);
        }

        if (! empty($result['found']) && ! empty($result['username'])) {
            $name = ! empty($result['name']) ? 'Hi '.$result['name'].'. ' : '';

            return [
                'reply' => $name.'Your Okusoma username is '.$result['username'].'. Sign in at /admin with that username and your password. Okusoma will then send a WhatsApp OTP. Knowing the username alone is not enough to open the account.',
                'sources' => [],
                'actions' => isset($result['actions']) ? $result['actions'] : [
                    ['label' => 'Sign in', 'href' => '/admin'],
                    ['label' => 'Forgot password', 'href' => '/forgot-password'],
                ],
                'escalate' => false,
            ];
        }

        if ($cacheKey) {
            Cache::put($cacheKey, ['step' => 'awaiting_identifier'], now()->addMinutes(15));
        }

        return [
            'reply' => ! empty($result['error'])
                ? $result['error']
                : 'No Okusoma account was found for that number. Check the WhatsApp number and try again.',
            'sources' => [],
            'actions' => isset($result['actions']) ? $result['actions'] : [
                ['label' => 'Sign in', 'href' => '/admin'],
                ['label' => 'Forgot password', 'href' => '/forgot-password'],
            ],
            'escalate' => false,
        ];
    }

    protected function tooManyLookups($conversationId)
    {
        $key = self::LOOKUP_PREFIX.$conversationId;
        $count = (int) Cache::get($key, 0);
        if ($count >= 8) {
            return true;
        }
        Cache::put($key, $count + 1, now()->addMinutes(15));

        return false;
    }

    protected function asksForUsername($message)
    {
        return (bool) preg_match('/username|user name|who am i|my (login|account)\b/i', $message);
    }

    protected function recentlyAskedForIdentifier($conversation)
    {
        if (! $conversation || ! method_exists($conversation, 'messages')) {
            return false;
        }

        $last = $conversation->messages()->where('role', 'assistant')->orderByDesc('id')->first();
        if (! $last) {
            return false;
        }

        return (bool) preg_match('/whatsapp number|username/i', (string) $last->content);
    }

    protected function extractIdentifier($message)
    {
        if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $message, $match)) {
            return $match[0];
        }

        if (preg_match('/(\+?\d[\d\s().-]{7,18}\d)/', $message, $match)) {
            return preg_replace('/[^\d+]/', '', $match[1]);
        }

        return null;
    }
}
