<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Services;

use App\Modules\Marketing\Models\SiteSetting;
use App\Modules\Platform\Models\PlatformSetting;
use Throwable;

/**
 * Réglages de la messagerie transactionnelle, administrés par le Super Admin.
 * Le mot de passe SMTP est chiffré (PlatformSetting.secret) et n'est jamais exposé (R-MSG-04).
 */
final class MailSettings
{
    public const string KEY = 'mail';

    /** Rôles destinataires des alertes plateforme (R-MSG-08). */
    public const array RECIPIENT_ROLES = ['admin', 'commercial', 'support'];

    /** Événements admin avec destinataires par défaut (rôle => actif). */
    public const array ADMIN_EVENT_DEFAULTS = [
        'platform.company_registered' => ['admin' => true, 'commercial' => true, 'support' => false],
        'marketing.lead_received' => ['admin' => false, 'commercial' => true, 'support' => true],
        'marketing.subscription_intent' => ['admin' => true, 'commercial' => true, 'support' => false],
        'marketing.subscription_reminder' => ['admin' => false, 'commercial' => true, 'support' => false],
        'billing.payment_proof' => ['admin' => true, 'commercial' => true, 'support' => false],
        'billing.plan_changed' => ['admin' => true, 'commercial' => true, 'support' => false],
    ];

    /** Préréglages des fournisseurs (tous en SMTP ; transports API possibles plus tard). */
    public const array PROVIDERS = [
        'hostinger' => ['label' => 'Hostinger SMTP', 'host' => 'smtp.hostinger.com', 'port' => 465, 'encryption' => 'smtps'],
        'mailersend' => ['label' => 'MailerSend (SMTP)', 'host' => 'smtp.mailersend.net', 'port' => 587, 'encryption' => 'tls'],
        'brevo' => ['label' => 'Brevo (SMTP)', 'host' => 'smtp-relay.brevo.com', 'port' => 587, 'encryption' => 'tls'],
        'ses' => ['label' => 'Amazon SES (SMTP)', 'host' => 'email-smtp.eu-west-1.amazonaws.com', 'port' => 465, 'encryption' => 'smtps'],
        'mailpit' => ['label' => 'Mailpit (bac à sable)', 'host' => 'kori-mailpit', 'port' => 1025, 'encryption' => 'none'],
    ];

    /**
     * @return array{
     *   enabled: bool,
     *   sandbox: bool,
     *   provider: string,
     *   host: string,
     *   port: int,
     *   encryption: string,
     *   from_address: string,
     *   from_name: string,
     *   username: string,
     *   password_set: bool,
     *   recipients: array{admin: string, commercial: string, support: string},
     *   test_allowlist: list<string>,
     *   admin_events: array<string, array{admin: bool, commercial: bool, support: bool}>,
     *   updated_at: string|null
     * }
     */
    public function all(): array
    {
        $setting = $this->record();
        /** @var array<string, mixed> $value */
        $value = is_array($setting?->value) ? $setting->value : [];

        return [
            'enabled' => (bool) ($value['enabled'] ?? true),
            'sandbox' => (bool) ($value['sandbox'] ?? config('kori.mail.sandbox_default')),
            'provider' => (string) ($value['provider'] ?? 'hostinger'),
            'host' => (string) ($value['host'] ?? config('mail.mailers.smtp.host', 'smtp.hostinger.com')),
            'port' => (int) ($value['port'] ?? config('mail.mailers.smtp.port', 465)),
            'encryption' => (string) ($value['encryption'] ?? (config('mail.mailers.smtp.scheme') === 'smtps' ? 'smtps' : 'tls')),
            'from_address' => (string) ($value['from_address'] ?? config('mail.from.address')),
            'from_name' => (string) ($value['from_name'] ?? config('mail.from.name')),
            'username' => (string) ($value['username'] ?? config('mail.mailers.smtp.username', '')),
            'password_set' => ($setting !== null && $setting->secret !== null && $setting->secret !== '') || (string) config('mail.mailers.smtp.password') !== '',
            'recipients' => $this->normalizeRecipients($value['recipients'] ?? null),
            'test_allowlist' => $this->normalizeAllowlist($value['test_allowlist'] ?? null),
            'admin_events' => $this->normalizeAdminEvents($value['admin_events'] ?? null),
            'updated_at' => $setting?->updated_at?->toIso8601String(),
        ];
    }

    public function enabled(): bool
    {
        return $this->all()['enabled'];
    }

    /** Valeur enregistrée par le Super Admin (peut différer du runtime hors production). */
    public function sandbox(): bool
    {
        return $this->all()['sandbox'];
    }

    /**
     * Mode réellement appliqué à l'envoi (R-MSG-03) : bac à sable forcé hors production
     * sauf MAIL_ALLOW_REAL_SMTP=true — à utiliser pour historique, flash et corps des mails.
     */
    public function isEffectivelySandbox(): bool
    {
        if ($this->sandbox()) {
            return true;
        }

        return ! app()->isProduction() && ! (bool) config('kori.mail.allow_real_smtp');
    }

    /**
     * Destinataire autorisé pour un test SMTP réel (hors bac à sable effectif).
     * En bac à sable : tout destinataire valide est accepté.
     */
    public function testRecipientAllowed(string $email): bool
    {
        $email = mb_strtolower(trim($email));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        if ($this->isEffectivelySandbox()) {
            return true;
        }

        return in_array($email, $this->all()['test_allowlist'], true);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function save(array $values, ?string $password = null): void
    {
        $setting = $this->record() ?? new PlatformSetting(['key' => self::KEY]);
        /** @var array<string, mixed> $current */
        $current = is_array($setting->value) ? $setting->value : [];

        $allowed = [
            'enabled', 'sandbox', 'provider', 'host', 'port', 'encryption', 'from_address', 'from_name', 'username',
            'recipients', 'test_allowlist', 'admin_events',
        ];
        $merged = array_merge($current, array_intersect_key($values, array_flip($allowed)));

        if (array_key_exists('recipients', $values)) {
            $merged['recipients'] = $this->normalizeRecipients($values['recipients']);
        }
        if (array_key_exists('test_allowlist', $values)) {
            $merged['test_allowlist'] = $this->normalizeAllowlist($values['test_allowlist']);
        }
        if (array_key_exists('admin_events', $values)) {
            $merged['admin_events'] = $this->normalizeAdminEvents($values['admin_events']);
        }

        $setting->value = $merged;
        // Mot de passe en écriture seule : vide = inchangé.
        if ($password !== null && $password !== '') {
            $setting->secret = $password;
        }
        $setting->save();
    }

    public function password(): ?string
    {
        $secret = $this->record()?->secret;

        return $secret !== null && $secret !== '' ? $secret : (((string) config('mail.mailers.smtp.password')) ?: null);
    }

    public function hostAllowed(string $host): bool
    {
        foreach ((array) config('kori.mail.allowed_hosts') as $pattern) {
            if (fnmatch((string) $pattern, mb_strtolower($host))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{admin: string, commercial: string, support: string}
     */
    private function normalizeRecipients(mixed $raw): array
    {
        $legacy = null;
        try {
            $legacy = SiteSetting::getValue('leads_notify_email');
        } catch (Throwable) {
            $legacy = null;
        }
        $legacyEmail = is_string($legacy) && filter_var($legacy, FILTER_VALIDATE_EMAIL) ? mb_strtolower($legacy) : '';

        $src = is_array($raw) ? $raw : [];
        $out = [];
        foreach (self::RECIPIENT_ROLES as $role) {
            $email = isset($src[$role]) && is_string($src[$role]) ? mb_strtolower(trim($src[$role])) : '';
            if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $email = '';
            }
            // Compat : commercial hérite de leads_notify_email si vide.
            if ($email === '' && $role === 'commercial') {
                $email = $legacyEmail;
            }
            $out[$role] = $email;
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    private function normalizeAllowlist(mixed $raw): array
    {
        $items = [];
        if (is_string($raw)) {
            $raw = preg_split('/[\s,;]+/', $raw) ?: [];
        }
        if (! is_array($raw)) {
            return [];
        }
        foreach ($raw as $item) {
            if (! is_string($item)) {
                continue;
            }
            $email = mb_strtolower(trim($item));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $items[] = $email;
            }
        }

        return array_values(array_unique($items));
    }

    /**
     * @return array<string, array{admin: bool, commercial: bool, support: bool}>
     */
    private function normalizeAdminEvents(mixed $raw): array
    {
        $src = is_array($raw) ? $raw : [];
        $out = [];
        foreach (self::ADMIN_EVENT_DEFAULTS as $type => $defaults) {
            $row = isset($src[$type]) && is_array($src[$type]) ? $src[$type] : [];
            $out[$type] = [
                'admin' => array_key_exists('admin', $row) ? (bool) $row['admin'] : $defaults['admin'],
                'commercial' => array_key_exists('commercial', $row) ? (bool) $row['commercial'] : $defaults['commercial'],
                'support' => array_key_exists('support', $row) ? (bool) $row['support'] : $defaults['support'],
            ];
        }

        return $out;
    }

    private function record(): ?PlatformSetting
    {
        try {
            /** @var PlatformSetting|null */
            return PlatformSetting::query()->where('key', self::KEY)->first();
        } catch (Throwable) {
            return null; // table absente (migrations en cours)
        }
    }
}
