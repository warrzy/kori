<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Messaging\Models\MailLog;
use App\Modules\Messaging\Notifications\SmtpTestNotification;
use App\Modules\Messaging\Services\MailSettings;
use App\Modules\Messaging\Services\SmtpTester;
use App\Modules\Platform\Services\PlatformAudit;
use App\Modules\Platform\Services\PlatformMonitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Administration SMTP (R-MSG-03, R-MSG-04, R-MSG-08) : mot de passe en écriture seule ;
 * destinataires admin/commercial/support + allowlist tests réels.
 */
final class EmailController extends Controller
{
    public function __construct(
        private readonly MailSettings $settings,
        private readonly PlatformAudit $audit,
    ) {}

    public function show(Request $request, PlatformMonitor $monitor): Response
    {
        $filters = $request->validate(['status' => ['nullable', 'in:queued,sent,failed,skipped']]);
        $logs = MailLog::query()->latest('id');
        if (! empty($filters['status'])) {
            $logs->where('status', $filters['status']);
        }

        $settings = $this->settings->all(); // password_set uniquement, jamais le mot de passe
        $sandboxForced = ! app()->isProduction() && ! (bool) config('kori.mail.allow_real_smtp');

        return Inertia::render('Platform/Emails', [
            'settings' => $settings,
            'sandboxForced' => $sandboxForced,
            'providers' => collect(MailSettings::PROVIDERS)->map(fn (array $p, string $k) => ['value' => $k, ...$p])->values()->all(),
            'allowedHosts' => config('kori.mail.allowed_hosts'),
            'adminEventLabels' => collect(MailSettings::ADMIN_EVENT_DEFAULTS)->map(
                fn (array $_, string $type) => [
                    'type' => $type,
                    'label' => (string) (config('kori.notifications.'.$type.'.label') ?? $type),
                ],
            )->values()->all(),
            'logs' => $logs->paginate(25)->withQueryString()->through(fn (MailLog $l) => $l->toPresentation()),
            'stats' => $monitor->mailStats(),
            'failedJobs' => $monitor->failedJobs(),
            'filters' => ['status' => $filters['status'] ?? null],
            'types' => collect((array) config('kori.notifications'))->map(fn (array $t, string $k) => ['type' => $k, 'label' => $t['label'], 'status' => $t['status'], 'configurable' => $t['configurable']])->values()->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'sandbox' => ['required', 'boolean'],
            'provider' => ['required', Rule::in(array_keys(MailSettings::PROVIDERS))],
            'host' => ['required', 'string', 'max:255'],
            'port' => ['required', 'integer', Rule::in([25, 465, 587, 1025, 2525])],
            'encryption' => ['required', Rule::in(['smtps', 'tls', 'none'])],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:100'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'recipients' => ['nullable', 'array'],
            'recipients.admin' => ['nullable', 'email', 'max:255'],
            'recipients.commercial' => ['nullable', 'email', 'max:255'],
            'recipients.support' => ['nullable', 'email', 'max:255'],
            'test_allowlist' => ['nullable', 'string', 'max:2000'],
            'admin_events' => ['nullable', 'array'],
        ], [], [
            'host' => 'serveur',
            'port' => 'port',
            'encryption' => 'chiffrement',
            'from_address' => 'adresse d\'expédition',
            'from_name' => 'nom d\'expédition',
            'username' => 'identifiant',
            'password' => 'mot de passe',
            'recipients.admin' => 'e-mail admin',
            'recipients.commercial' => 'e-mail commercial',
            'recipients.support' => 'e-mail support',
            'test_allowlist' => 'liste d\'autorisation des tests',
        ]);

        if (! $this->settings->hostAllowed((string) $data['host'])) {
            throw ValidationException::withMessages(['host' => 'Ce serveur n\'est pas dans la liste des serveurs autorisés.']);
        }

        $password = $data['password'] ?? null;
        unset($data['password']);

        if (isset($data['admin_events']) && is_array($data['admin_events'])) {
            $normalized = [];
            foreach (array_keys(MailSettings::ADMIN_EVENT_DEFAULTS) as $type) {
                $row = $data['admin_events'][$type] ?? [];
                $normalized[$type] = [
                    'admin' => (bool) ($row['admin'] ?? false),
                    'commercial' => (bool) ($row['commercial'] ?? false),
                    'support' => (bool) ($row['support'] ?? false),
                ];
            }
            $data['admin_events'] = $normalized;
        }

        $this->settings->save($data, is_string($password) ? $password : null);
        Artisan::call('queue:restart');

        $this->audit->log('platform.mail_settings_updated', null, [
            ...array_diff_key($data, ['username' => true, 'recipients' => true, 'test_allowlist' => true]),
            'password_changed' => is_string($password) && $password !== '',
            'recipients_set' => isset($data['recipients']),
            'allowlist_count' => count($this->settings->all()['test_allowlist']),
        ]);

        return back()->with('success', 'Réglages de messagerie enregistrés.');
    }

    public function testConnection(SmtpTester $tester): RedirectResponse
    {
        $result = $tester->test();
        $this->audit->log('platform.mail_connection_tested', null, ['ok' => $result['ok']]);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function testSend(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'to' => ['nullable', 'email', 'max:255'],
        ], [], ['to' => 'destinataire']);

        /** @var User $user */
        $user = $request->user();
        $to = isset($data['to']) && is_string($data['to']) && $data['to'] !== ''
            ? mb_strtolower($data['to'])
            : mb_strtolower($user->email);

        if (! $this->settings->enabled()) {
            throw ValidationException::withMessages([
                'to' => 'Envoi désactivé : activez la messagerie avant d\'envoyer un test.',
            ]);
        }

        if (! $this->settings->testRecipientAllowed($to)) {
            throw ValidationException::withMessages([
                'to' => 'Destinataire hors liste d\'autorisation pour un envoi hors bac à sable. Ajoutez-le dans les réglages messagerie.',
            ]);
        }

        $target = User::query()->where('email', $to)->first();
        if ($target !== null) {
            $target->notify(new SmtpTestNotification);
            $this->audit->log('platform.mail_test_sent', $target);
        } else {
            Notification::route('mail', $to)->notify(new SmtpTestNotification);
            $this->audit->log('platform.mail_test_sent', null, ['recipient' => $to]);
        }

        return back()->with('success', 'E-mail de test mis en file d\'attente vers '.$to.($this->settings->isEffectivelySandbox() ? ' (bac à sable : visible dans Mailpit ou le journal).' : '.'));
    }
}
