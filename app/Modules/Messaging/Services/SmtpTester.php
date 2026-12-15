<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Services;

use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Throwable;

/**
 * Test de connexion SMTP sans envoi. Les messages d'erreur sont nettoyés de tout secret.
 */
final readonly class SmtpTester
{
    public function __construct(private MailSettings $settings) {}

    /**
     * @return array{ok: bool, message: string}
     */
    public function test(): array
    {
        $s = $this->settings->all();
        if (! $this->settings->hostAllowed($s['host'])) {
            return ['ok' => false, 'message' => 'Serveur non autorisé : '.$s['host'].'.'];
        }

        $transport = new EsmtpTransport($s['host'], $s['port'], $s['encryption'] === 'smtps');
        if ($s['encryption'] === 'none') {
            $transport->setAutoTls(false);
        }
        if ($s['username'] !== '') {
            $transport->setUsername($s['username']);
            $transport->setPassword((string) $this->settings->password());
        }

        try {
            $transport->start();
            $transport->stop();

            return ['ok' => true, 'message' => 'Connexion réussie à '.$s['host'].':'.$s['port'].'.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => self::sanitize($e->getMessage(), $this->settings->password())];
        }
    }

    public static function sanitize(string $message, ?string $secret = null): string
    {
        if ($secret !== null && $secret !== '') {
            $message = str_replace([$secret, base64_encode($secret)], '••••••', $message);
        }
        // Les échanges AUTH contiennent des identifiants encodés : on ne garde que la première ligne.
        $message = strtok($message, "\n") ?: $message;

        return mb_substr($message, 0, 480);
    }
}
