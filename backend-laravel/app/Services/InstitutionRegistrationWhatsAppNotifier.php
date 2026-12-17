<?php

namespace App\Services;

use App\InstitutionRegistrationRequest;
use App\Services\Messaging\NotificationMessageFormatter;
use App\Services\Messaging\WhatsAppService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class InstitutionRegistrationWhatsAppNotifier
{
    protected $whatsapp;

    protected $formatter;

    public function __construct(?WhatsAppService $whatsapp = null)
    {
        $this->whatsapp = $whatsapp ?: new WhatsAppService();
        $this->formatter = new NotificationMessageFormatter();
    }

    public function frontendBase(): string
    {
        return rtrim((string) env('FRONTEND_URL', env('APP_URL', 'https://okusoma.com')), '/');
    }

    public function platformNotifyPhone(): ?string
    {
        $raw = config('services.platform_notify_whatsapp', env('PLATFORM_NOTIFY_WHATSAPP', '+250794006160'));

        return $this->whatsapp->normalizePhoneNumber((string) $raw) ?: null;
    }

    public function notifyPlatformOfNewRequest(InstitutionRegistrationRequest $record): void
    {
        if (! $this->whatsapp->isConfigured()) {
            Log::warning('Institution request WhatsApp skipped: messaging not configured.');

            return;
        }

        $to = $this->platformNotifyPhone();
        if (! $to) {
            Log::warning('Institution request WhatsApp skipped: PLATFORM_NOTIFY_WHATSAPP missing.');

            return;
        }

        $approveUrl = $this->frontendBase().'/admin?redirect='.rawurlencode('/institution-requests?tab=awaiting&request_id='.$record->id);
        $message = $this->formatter->format(
            'NEW INSTITUTION REQUEST',
            null,
            [
                $this->formatter->field('Institution', (string) $record->institution_name, '▫️', 'Établissement'),
                $this->formatter->field('Contact', (string) $record->contact_person, '▫️', 'Contact'),
                $this->formatter->field('Phone', (string) $record->phone, '▫️', 'Téléphone'),
                $this->formatter->field('Email', (string) $record->email, '▫️', 'Email'),
                $this->formatter->field(
                    'Location',
                    trim(($record->city ?: '—').', '.($record->country ?: '—'), ' ,'),
                    '▫️',
                    'Lieu'
                ),
                $this->formatter->action('Review & approve: '.$approveUrl, 'Examiner et approuver : '.$approveUrl),
            ],
            null,
            '📥',
            'NOUVELLE DEMANDE D’ÉTABLISSEMENT'
        );

        $result = $this->whatsapp->sendTextMessage($to, $message, 'institution_request_admin');
        if (! ($result['success'] ?? false)) {
            Log::warning('Institution request WhatsApp to platform failed', [
                'request_id' => $record->id,
                'error' => $result['error'] ?? null,
            ]);
        }
    }

    /**
     * Issue a one-time admin setup token and WhatsApp the applicant.
     *
     * @return string|null Plain token (for tests); null if WhatsApp skipped after token saved.
     */
    public function issueAdminSetupInvite(InstitutionRegistrationRequest $record): ?string
    {
        $plain = Str::random(48);
        $record->admin_setup_token_hash = hash('sha256', $plain);
        $record->admin_setup_token_expires_at = now()->addDays(7);
        $record->admin_setup_completed_at = null;
        $record->save();

        if (! $this->whatsapp->isConfigured()) {
            Log::warning('Institution approval WhatsApp skipped: messaging not configured.', [
                'request_id' => $record->id,
            ]);

            return $plain;
        }

        $to = $this->whatsapp->normalizePhoneNumber((string) $record->phone);
        if (! $to) {
            Log::warning('Institution approval WhatsApp skipped: invalid applicant phone.', [
                'request_id' => $record->id,
            ]);

            return $plain;
        }

        $setupUrl = $this->frontendBase().'/setup-institution-admin/'.$plain;
        $message = $this->formatter->format(
            'INSTITUTION APPROVED',
            $this->formatter->greeting($record->contact_person),
            [
                $this->formatter->summary(
                    'Your institution "'.$record->institution_name.'" has been approved.',
                    'Votre établissement « '.$record->institution_name.' » a été approuvé.'
                ),
                $this->formatter->field('Setup link (7 days)', $setupUrl, '▫️', 'Lien de configuration (7 jours)'),
                $this->formatter->action(
                    'Sign in after setup: '.$this->frontendBase().'/admin',
                    'Connectez-vous après configuration : '.$this->frontendBase().'/admin'
                ),
            ],
            $record->institution_name,
            '✅',
            'ÉTABLISSEMENT APPROUVÉ'
        );

        $result = $this->whatsapp->sendTextMessage($to, $message, 'institution_request_approved');
        if (! ($result['success'] ?? false)) {
            Log::warning('Institution approval WhatsApp to applicant failed', [
                'request_id' => $record->id,
                'error' => $result['error'] ?? null,
            ]);
        }

        return $plain;
    }
}
