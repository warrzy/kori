<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Console;

use App\Modules\Marketing\Models\SiteSetting;
use App\Modules\Messaging\Models\MailLog;
use App\Modules\Messaging\Services\MailConfigurator;
use App\Modules\Messaging\Services\MailSettings;
use Illuminate\Console\Command;
use Throwable;

/**
 * Diagnostic exploitation messagerie : config, sandbox, notifications admin, historique récent.
 * N'affiche jamais de secret (R-MSG-04).
 */
final class DiagnoseMailCommand extends Command
{
    protected $signature = 'kori:mail:diagnose';

    protected $description = 'Diagnostique la messagerie transactionnelle (config, sandbox, notifications admin, journal)';

    public function handle(MailSettings $settings, MailConfigurator $configurator): int
    {
        // Avant apply() : valeur process/.env brute (évite confondre avec le mailer sandbox effectif).
        // Pas de env() : Larastan / config cachée — lecture directe du process env.
        $rawMailer = $_ENV['MAIL_MAILER'] ?? $_SERVER['MAIL_MAILER'] ?? null;
        $envMailer = is_string($rawMailer) && $rawMailer !== '' ? $rawMailer : '(non défini)';

        $configurator->apply();
        $all = $settings->all();
        $recipients = $all['recipients'];

        $this->info('=== Messagerie KORI — diagnostic ===');
        $this->newLine();

        $this->table(['Clé', 'Valeur'], [
            ['Envoi activé', $all['enabled'] ? 'oui' : 'non'],
            ['Sandbox (réglage)', $all['sandbox'] ? 'oui' : 'non'],
            ['Sandbox effectif', $settings->isEffectivelySandbox() ? 'oui (R-MSG-03)' : 'non'],
            ['MAIL_ALLOW_REAL_SMTP', config('kori.mail.allow_real_smtp') ? 'true' : 'false'],
            ['Fournisseur', $all['provider']],
            ['Hôte', $all['host']],
            ['Hôte autorisé', $settings->hostAllowed($all['host']) ? 'oui' : 'NON'],
            ['Port', (string) $all['port']],
            ['Chiffrement', $all['encryption']],
            ['From', $all['from_name'].' <'.$all['from_address'].'>'],
            ['Identifiant', $all['username'] !== '' ? $all['username'] : '(vide)'],
            ['Mot de passe', $all['password_set'] ? 'défini (chiffré)' : 'absent'],
            ['Mailer effectif', $configurator->currentMailer()],
            ['MAIL_MAILER (.env)', $envMailer],
            ['Sandbox mailer', (string) (config('kori.mail.sandbox_mailer') ?: '(non défini)')],
            ['APP_ENV', (string) app()->environment()],
        ]);

        $this->newLine();
        $this->info('Destinataires alertes (R-MSG-08)');
        foreach (MailSettings::RECIPIENT_ROLES as $role) {
            $email = $recipients[$role];
            $this->line('  '.$role.' : '.($email !== '' ? $email : '(vide)'));
        }
        $allowlist = $all['test_allowlist'];
        $this->line('  allowlist tests : '.(count($allowlist) > 0 ? implode(', ', $allowlist) : '(vide)'));

        $this->newLine();
        $this->info('Compatibilité CMS (leads_notify_email)');
        $notify = null;
        $settingsReadable = true;
        try {
            $notify = SiteSetting::getValue('leads_notify_email');
        } catch (Throwable $e) {
            $settingsReadable = false;
            $this->warn('  Impossible de lire site_settings : '.$e->getMessage());
        }
        if ($settingsReadable) {
            if (is_string($notify) && filter_var($notify, FILTER_VALIDATE_EMAIL)) {
                $this->line('  Héritage commercial si vide : '.$notify);
            } else {
                $this->warn('  Non configuré — utile seulement si destinataire commercial est vide.');
                $this->line('  Configurer via /super-admin/emails ou /super-admin/site/seo.');
            }
        }

        $this->newLine();
        $this->info('Journal mail_logs (24 h)');
        try {
            $since = now()->subDay();
            $counts = [
                'sent' => MailLog::query()->where('created_at', '>=', $since)->where('status', MailLog::STATUS_SENT)->count(),
                'queued' => MailLog::query()->where('created_at', '>=', $since)->where('status', MailLog::STATUS_QUEUED)->count(),
                'failed' => MailLog::query()->where('created_at', '>=', $since)->where('status', MailLog::STATUS_FAILED)->count(),
                'skipped' => MailLog::query()->where('created_at', '>=', $since)->where('status', MailLog::STATUS_SKIPPED)->count(),
            ];
            $this->table(['Statut', 'Nombre'], collect($counts)->map(fn ($n, $s) => [$s, (string) $n])->values()->all());

            $recent = MailLog::query()->latest('id')->limit(5)->get(['type', 'recipient', 'status', 'sandbox', 'created_at']);
            if ($recent->isEmpty()) {
                $this->line('  Aucun envoi journalisé.');
            } else {
                $this->line('  Derniers envois :');
                foreach ($recent as $log) {
                    $this->line(sprintf(
                        '  · %s → %s [%s]%s %s',
                        $log->type,
                        $log->recipient,
                        $log->status,
                        $log->sandbox ? ' sandbox' : '',
                        $log->created_at->toDateTimeString(),
                    ));
                }
            }
        } catch (Throwable $e) {
            $this->warn('  Impossible de lire mail_logs : '.$e->getMessage());
        }

        $this->newLine();
        $this->info('Commandes utiles');
        $this->line('  php artisan kori:mail:configure');
        $this->line('  php artisan kori:mail:test --send --to=admin@exemple.ci --force');
        $this->line('  UI : /super-admin/emails');

        $issues = [];
        if (! $all['enabled']) {
            $issues[] = 'Envoi désactivé.';
        }
        if (! $settings->hostAllowed($all['host'])) {
            $issues[] = 'Hôte SMTP hors liste autorisée.';
        }
        if (! $all['password_set'] && ! $settings->isEffectivelySandbox() && $all['username'] !== '') {
            $issues[] = 'Mot de passe SMTP absent alors qu\'un identifiant est défini.';
        }
        if ($recipients['commercial'] === '' && $settingsReadable && (! is_string($notify) || ! filter_var($notify, FILTER_VALIDATE_EMAIL))) {
            $issues[] = 'Aucun destinataire commercial (ni leads_notify_email de secours).';
        }
        if ($recipients['admin'] === '' && $recipients['commercial'] === '' && $recipients['support'] === '') {
            $issues[] = 'Aucun destinataire admin/commercial/support configuré.';
        }

        $this->newLine();
        if ($issues === []) {
            $this->info('Diagnostic : aucun blocage critique détecté.');

            return self::SUCCESS;
        }

        $this->warn('Points d\'attention :');
        foreach ($issues as $issue) {
            $this->line('  · '.$issue);
        }

        return self::SUCCESS; // diagnostic informatif, pas un échec dur
    }
}
