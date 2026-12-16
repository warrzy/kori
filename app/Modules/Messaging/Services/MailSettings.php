<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Services;

use App\Modules\Platform\Models\PlatformSetting;
use Throwable;

/**
 * Réglages de la messagerie transactionnelle, administrés par le Super Admin.
 * Le mot de passe SMTP est chiffré (PlatformSetting.secret) et n'est jamais exposé (R-MSG-04).
 */
final class MailSettings
{
    public const string KEY = 'mail';

    /** Préréglages des fournisseurs (tous en SMTP ; transports API possibles plus tard). */
    public const array PROVIDERS = [
        'hostinger' => ['label' => 'Hostinger SMTP', 'host' => 'smtp.hostinger.com', 'port' => 465, 'encryption' => 'smtps'],
        'mailersend' => ['label' => 'MailerSend (SMTP)', 'host' => 'smtp.mailersend.net', 'port' => 587, 'encryption' => 'tls'],
        'brevo' => ['label' => 'Brevo (SMTP)', 'host' => 'smtp-relay.brevo.com', 'port' => 587, 'encryption' => 'tls'],
        'ses' => ['label' => 'Amazon SES (SMTP)', 'host' => 'email-smtp.eu-west-1.amazonaws.com', 'port' => 465, 'encryption' => 'smtps'],
        'mailpit' => ['label' => 'Mailpit (bac à sable)', 'host' => 'kori-mailpit', 'port' => 1025, 'encryption' => 'none'],
    ];

    /**
     * @return array{enabled: bool, sandbox: bool, provider: string, host: string, port: int, encryption: string, from_address: string, from_name: string, username: string, password_set: bool, updated_at: string|null}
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
     * @param  array<string, mixed>  $values
     */
    public function save(array $values, ?string $password = null): void
    {
        $setting = $this->record() ?? new PlatformSetting(['key' => self::KEY]);
        /** @var array<string, mixed> $current */
        $current = is_array($setting->value) ? $setting->value : [];
        $setting->value = array_merge($current, array_intersect_key($values, array_flip([
            'enabled', 'sandbox', 'provider', 'host', 'port', 'encryption', 'from_address', 'from_name', 'username',
        ])));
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
