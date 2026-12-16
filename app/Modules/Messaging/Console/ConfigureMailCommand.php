<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Console;

use App\Modules\Messaging\Services\MailConfigurator;
use App\Modules\Messaging\Services\MailSettings;
use App\Modules\Platform\Services\PlatformAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Configure la messagerie transactionnelle en CLI (R-MSG-04).
 * Le mot de passe SMTP n'est jamais passé en argument : invite secrète ou MAIL_PASSWORD (automation).
 */
final class ConfigureMailCommand extends Command
{
    protected $signature = 'kori:mail:configure
                            {--provider= : Préréglage (hostinger, mailpit, …)}
                            {--host= : Serveur SMTP}
                            {--port= : Port (25, 465, 587, 1025, 2525)}
                            {--encryption= : smtps|tls|none}
                            {--from-address= : Adresse d\'expédition}
                            {--from-name= : Nom d\'expédition}
                            {--username= : Identifiant SMTP}
                            {--enabled= : 1|0 — envoi activé}
                            {--sandbox= : 1|0 — bac à sable}
                            {--force : Confirme sans invite (CI / automation)}';

    protected $description = 'Configure le SMTP transactionnel (mot de passe interactif sécurisé, jamais en argument)';

    public function handle(MailSettings $settings, MailConfigurator $configurator, PlatformAudit $audit): int
    {
        $current = $settings->all();
        $providers = array_keys(MailSettings::PROVIDERS);

        $provider = $this->resolveProvider($providers, (string) ($this->option('provider') ?: $current['provider']));
        $preset = MailSettings::PROVIDERS[$provider];

        $host = $this->stringOptionOrAsk('host', 'Serveur SMTP', (string) ($this->option('host') ?: ($preset['host'] ?? $current['host'])));
        $port = (int) $this->stringOptionOrAsk('port', 'Port', (string) ($this->option('port') ?: (string) ($preset['port'] ?? $current['port'])));
        $encryption = $this->stringOptionOrAsk(
            'encryption',
            'Chiffrement (smtps|tls|none)',
            (string) ($this->option('encryption') ?: ($preset['encryption'] ?? $current['encryption'])),
        );
        $fromAddress = $this->stringOptionOrAsk('from-address', 'Adresse d\'expédition', (string) ($this->option('from-address') ?: $current['from_address']));
        $fromName = $this->stringOptionOrAsk('from-name', 'Nom d\'expédition', (string) ($this->option('from-name') ?: $current['from_name']));
        $username = $this->stringOptionOrAsk('username', 'Identifiant SMTP (vide autorisé)', (string) ($this->option('username') ?: $current['username']));

        $enabled = $this->resolveBool('enabled', 'Activer l\'envoi ?', $current['enabled']);
        $sandbox = $this->resolveBool('sandbox', 'Mode bac à sable ?', $current['sandbox']);

        $password = $this->resolvePassword($current['password_set']);

        $payload = [
            'enabled' => $enabled,
            'sandbox' => $sandbox,
            'provider' => $provider,
            'host' => $host,
            'port' => $port,
            'encryption' => $encryption,
            'from_address' => $fromAddress,
            'from_name' => $fromName,
            'username' => $username,
        ];

        try {
            validator($payload, [
                'enabled' => ['required', 'boolean'],
                'sandbox' => ['required', 'boolean'],
                'provider' => ['required', Rule::in($providers)],
                'host' => ['required', 'string', 'max:255'],
                'port' => ['required', 'integer', Rule::in([25, 465, 587, 1025, 2525])],
                'encryption' => ['required', Rule::in(['smtps', 'tls', 'none'])],
                'from_address' => ['required', 'email', 'max:255'],
                'from_name' => ['required', 'string', 'max:100'],
                'username' => ['nullable', 'string', 'max:255'],
            ], [], [
                'host' => 'serveur',
                'port' => 'port',
                'encryption' => 'chiffrement',
                'from_address' => 'adresse d\'expédition',
                'from_name' => 'nom d\'expédition',
            ])->validate();
        } catch (ValidationException $e) {
            foreach ($e->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->error($message);
                }
            }

            return self::FAILURE;
        }

        if (! $settings->hostAllowed($host)) {
            $this->error('Serveur non autorisé : '.$host.'.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Enregistrer ces réglages SMTP ?', true)) {
            $this->warn('Annulé.');

            return self::FAILURE;
        }

        $settings->save($payload, $password);
        $configurator->apply();
        Artisan::call('queue:restart');

        $audit->log('platform.mail_settings_updated', null, [
            ...array_diff_key($payload, ['username' => true]),
            'password_changed' => $password !== null && $password !== '',
            'via' => 'cli:kori:mail:configure',
        ]);

        $this->info('Réglages de messagerie enregistrés.');
        $this->line('Mot de passe : '.($settings->all()['password_set'] ? 'défini (chiffré)' : 'absent'));
        $this->line('Mailer effectif : '.$configurator->currentMailer().($settings->isEffectivelySandbox() ? ' (bac à sable)' : ''));

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $providers
     */
    private function resolveProvider(array $providers, string $default): string
    {
        $option = $this->option('provider');
        if (is_string($option) && $option !== '') {
            return $option;
        }

        if ($this->option('force')) {
            return $default;
        }

        $choice = $this->choice('Fournisseur', $providers, array_search($default, $providers, true) ?: 0);

        return is_string($choice) ? $choice : $default;
    }

    private function stringOptionOrAsk(string $option, string $question, string $default): string
    {
        $value = $this->option($option);
        if (is_string($value) && $value !== '') {
            return $value;
        }

        if ($this->option('force')) {
            return $default;
        }

        return (string) $this->ask($question, $default);
    }

    private function resolveBool(string $option, string $question, bool $default): bool
    {
        $raw = $this->option($option);
        if (is_string($raw) && $raw !== '') {
            return in_array(mb_strtolower($raw), ['1', 'true', 'yes', 'oui'], true);
        }

        if ($this->option('force')) {
            return $default;
        }

        return (bool) $this->confirm($question, $default);
    }

    private function resolvePassword(bool $passwordSet): ?string
    {
        // Jamais d'argument CLI : historique / ps / CI logs (R-MSG-04).
        $fromEnv = getenv('MAIL_PASSWORD');
        if (is_string($fromEnv) && $fromEnv !== '') {
            $this->comment('Mot de passe lu depuis la variable d\'environnement MAIL_PASSWORD.');

            return $fromEnv;
        }

        if ($this->option('force')) {
            return null; // conserver l'existant
        }

        $hint = $passwordSet
            ? 'Laisser vide pour conserver le mot de passe actuel'
            : 'Aucun mot de passe enregistré — saisie requise pour un SMTP authentifié';
        $password = $this->secret('Mot de passe SMTP ('.$hint.')');

        return is_string($password) && $password !== '' ? $password : null;
    }
}
