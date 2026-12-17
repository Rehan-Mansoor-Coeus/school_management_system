<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'twilio' => [
        'account_sid' => env('TWILIO_ACCOUNT_SID'),
        'auth_token' => env('TWILIO_AUTH_TOKEN'),
        'phone_number' => env('TWILIO_PHONE_NUMBER'),
        'whatsapp_from' => env('TWILIO_WHATSAPP_FROM'),
        'announcement_content_sid' => env('TWILIO_WHATSAPP_ANNOUNCEMENT_CONTENT_SID'),
    ],

    'whatsapp' => [
        'provider' => env('WHATSAPP_PROVIDER', 'wasender'),
        'mai_access_token' => env('MAI_ACCESS_TOKEN', ''),
        'mai_access_token_fallback' => env('MAI_ACCESS_TOKEN_FALLBACK', ''),
        'mai_webhook_secret' => env('MAI_WEBHOOK_SECRET', ''),
        'mai_webhook_secret_fallback' => env('MAI_WEBHOOK_SECRET_FALLBACK', ''),
        'mai_api_url' => env('MAI_API_URL', 'https://whatsmai.com/api/send-message'),
    ],

    'wasender' => [
        'provider' => env('WHATSAPP_PROVIDER', 'wasender'),
        'mai_access_token' => env('MAI_ACCESS_TOKEN', ''),
        'mai_access_token_fallback' => env('MAI_ACCESS_TOKEN_FALLBACK', ''),
        'mai_webhook_secret' => env('MAI_WEBHOOK_SECRET', ''),
        'mai_webhook_secret_fallback' => env('MAI_WEBHOOK_SECRET_FALLBACK', ''),
        'mai_api_url' => env('MAI_API_URL', 'https://whatsmai.com/api/send-message'),

        'base_url' => env('WASENDER_BASE_URL', env('WASENDER_API_BASE_URL', 'https://wasenderapi.com')),
        'api_key' => env('WASENDER_API_KEY', env('WASENDER_API_TOKEN')),
        'token' => env('WASENDER_API_KEY', env('WASENDER_API_TOKEN')),
        'session_id' => env('WASENDER_SESSION_ID'),
    ],

    // Platform WhatsApp for new institution applications (approve link).
    'platform_notify_whatsapp' => env('PLATFORM_NOTIFY_WHATSAPP', env('ASSMS_WHATSAPP', '+250794006160')),

    'flutterwave' => [
        'secret_key' => env('FLUTTERWAVE_SECRET_KEY'),
        'public_key' => env('FLUTTERWAVE_PUBLIC_KEY'),
    ],

    'stripe' => [
        'key' => env('STRIPE_PUBLISHABLE_KEY'),
        'secret' => env('STRIPE_SECRET_KEY'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'currency' => env('STRIPE_CURRENCY', 'usd'),
    ],

    'campay' => [
        'username' => env('CAMPAY_USERNAME'),
        'password' => env('CAMPAY_PASSWORD'),
        'environment' => env('CAMPAY_ENV', 'DEV'),
        'currency' => env('CAMPAY_CURRENCY', 'XAF'),
    ],

    'pawapay' => [
        'api_token' => env('PAWAPAY_API_TOKEN'),
        'base_url' => env('PAWAPAY_BASE_URL', 'https://api.pawapay.io'),
        'deposit_callback_url' => env('PAWAPAY_DEPOSIT_CALLBACK_URL', env('APP_URL').'/api/payments/pawapay/deposits/callback'),
        'checkout_callback_url' => env('PAWAPAY_CHECKOUT_CALLBACK_URL', env('APP_URL').'/api/payments/pawapay/checkouts/callback'),
        'payout_callback_url' => env('PAWAPAY_PAYOUT_CALLBACK_URL', env('APP_URL').'/api/payments/pawapay/payouts/callback'),
        'refund_callback_url' => env('PAWAPAY_REFUND_CALLBACK_URL', env('APP_URL').'/api/payments/pawapay/refunds/callback'),
        'fx_url' => env('PAWAPAY_FX_URL', 'https://open.er-api.com/v6/latest/USD'),
    ],

];
