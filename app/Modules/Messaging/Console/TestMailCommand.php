<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Console;

use App\Models\User;
use App\Modules\Messaging\Models\MailLog;
use App\Modules\Messaging\Notifications\SmtpTestNotification;
use App\Modules\Messaging\Services\MailConfigurator;
use App\Modules\Messaging\Services\MailSettings;
use App\Modules\Messaging\Services\SmtpTester;
use App\Modules\Platform\Services\PlatformAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/**
 * Teste la connexion SMTP et/ou envoie un e-mail de preuve (Mailpit en recette).
 */
final class TestMailCommand extends Command
{
    protected $signature = 'kori:mail:test
                            {--connection : Tester uniquement la connexion SMTP}
                            {--send : Envoyer uniquement un e-mail de test}
                            {--to= : Destinataire du test (sinon premier Super Admin)}
                            {--force : Sans confirmation}';

    protected $description = 'Teste la connexion SMTP et/ou envoie un e-mail de test (preuve Mailpit / journal)';

    public function handle(
        MailSettings $settings,
        MailConfigurator $configurator,
        SmtpTester $tester,
        PlatformAudit $audit,
    ): int {
        $configurator->apply();

        $doConnection = (bool) $this->option('connection') || (! $this->option('connection') && ! $this->option('send'));
        $doSend = (bool) $this->option('send') || (! $this->option('connection') && ! $this->option('send'));

        $ok = true;

        if ($doConnection) {
            if ($settings->isEffectivelySandbox()) {
                $this->warn('Bac à sable actif : le test de connexion SMTP réel est ignoré (R-MSG-03).');
                $this->line('Mailer effectif : '.$configurator->currentMailer());
            } else {
                $result = $tester->test();
                $audit->log('platform.mail_connection_tested', null, [
                    'ok' => $result['ok'],
                    'via' => 'cli:kori:mail:test',
                ]);
                if ($result['ok']) {
                    $this->info($result['message']);
                } else {
                    $this->error($result['message']);
                    $ok = false;
                }
            }
        }

        if ($doSend) {
            $to = $this->resolveRecipient();
            if ($to === null) {
                $this->error('Aucun destinataire : passez --to= ou créez un Super Admin (kori:platform-admin).');

                return self::FAILURE;
            }

            if (! $settings->enabled()) {
                $this->error('Envoi désactivé : l\'e-mail de test serait ignoré (journal « skipped »).');
                $this->line('Activez via kori:mail:configure --enabled=1 ou /super-admin/emails.');

                return self::FAILURE;
            }

            if (! $settings->testRecipientAllowed($to)) {
                $this->error('Destinataire hors allowlist pour un envoi hors bac à sable : '.$to);
                $this->line('Ajoutez-le via /super-admin/emails (test_allowlist) ou restez en sandbox Mailpit.');

                return self::FAILURE;
            }

            if (! $this->option('force') && ! $this->confirm('Envoyer un e-mail de test à '.$to.' ?', true)) {
                $this->warn('Envoi annulé.');

                return $ok ? self::SUCCESS : self::FAILURE;
            }

            $user = User::query()->where('email', $to)->first();
            if ($user !== null) {
                $user->notify(new SmtpTestNotification);
                $audit->log('platform.mail_test_sent', $user, ['via' => 'cli:kori:mail:test']);
            } else {
                Notification::route('mail', $to)->notify(new SmtpTestNotification);
                $audit->log('platform.mail_test_sent', null, [
                    'recipient' => $to,
                    'via' => 'cli:kori:mail:test',
                ]);
            }

            $latest = MailLog::query()
                ->where('type', 'platform.smtp_test')
                ->where('recipient', $to)
                ->latest('id')
                ->first();
            if ($latest !== null && $latest->status === MailLog::STATUS_SKIPPED) {
                $this->error('E-mail de test ignoré (skipped) — rien n\'a été mis en file vers '.$to.'.');
                $ok = false;
            } else {
                $sandbox = $settings->isEffectivelySandbox();
                $this->info('E-mail de test mis en file vers '.$to.($sandbox
                    ? ' (bac à sable : visible dans Mailpit ou le journal).'
                    : '.'));
                $this->line('Mailer : '.$configurator->currentMailer());
            }
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    private function resolveRecipient(): ?string
    {
        $to = $this->option('to');
        if (is_string($to) && $to !== '') {
            if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
                $this->error('Destinataire invalide : '.$to.' (corrigez --to=).');

                return null;
            }

            return mb_strtolower($to);
        }

        $admin = User::query()->where('is_platform_admin', true)->orderBy('id')->value('email');

        return is_string($admin) && $admin !== '' ? mb_strtolower($admin) : null;
    }
}
