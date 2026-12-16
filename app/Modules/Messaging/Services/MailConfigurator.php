<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Services;

/**
 * Applique les réglages du Super Admin à la configuration Laravel (au démarrage et avant chaque envoi).
 *  - bac à sable : mailer « sandbox » (Mailpit en Docker, journal sinon) — aucun envoi externe (R-MSG-03) ;
 *  - production  : mailer « smtp » paramétré (Hostinger : smtps, port 465).
 */
final readonly class MailConfigurator
{
    public function __construct(private MailSettings $settings) {}

    public function apply(): void
    {
        $s = $this->settings->all();

        config([
            'mail.from.address' => $s['from_address'] ?: config('mail.from.address'),
            'mail.from.name' => $s['from_name'] ?: config('mail.from.name'),
        ]);

        // Hors production : bac à sable forcé sauf MAIL_ALLOW_REAL_SMTP=true (R-MSG-03).
        $forceSandbox = $s['sandbox']
            || (! app()->isProduction() && ! (bool) config('kori.mail.allow_real_smtp'));

        if ($forceSandbox) {
            $this->applySandbox();

            return;
        }

        if (! $this->settings->hostAllowed($s['host'])) {
            config(['mail.default' => 'log']);

            return;
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $s['host'],
            'mail.mailers.smtp.port' => $s['port'],
            'mail.mailers.smtp.scheme' => $s['encryption'] === 'smtps' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.username' => $s['username'] ?: null,
            'mail.mailers.smtp.password' => $this->settings->password(),
        ]);
        app('mail.manager')->purge('smtp');
    }

    private function applySandbox(): void
    {
        $sandbox = config('kori.mail.sandbox_mailer');
        if (is_string($sandbox) && $sandbox !== '' && array_key_exists($sandbox, (array) config('mail.mailers'))) {
            config(['mail.default' => $sandbox]);
        } elseif (config('mail.default') === 'smtp') {
            config(['mail.default' => 'log']); // jamais de SMTP réel en bac à sable
        }
    }

    public function currentMailer(): string
    {
        return (string) config('mail.default');
    }
}
