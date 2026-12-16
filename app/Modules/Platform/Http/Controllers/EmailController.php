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
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Administration SMTP (R-MSG-03, R-MSG-04) : le mot de passe est en écriture seule et chiffré.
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
        ], [], ['host' => 'serveur', 'port' => 'port', 'encryption' => 'chiffrement', 'from_address' => 'adresse d\'expédition', 'from_name' => 'nom d\'expédition', 'username' => 'identifiant', 'password' => 'mot de passe']);

        if (! $this->settings->hostAllowed((string) $data['host'])) {
            throw ValidationException::withMessages(['host' => 'Ce serveur n\'est pas dans la liste des serveurs autorisés.']);
        }

        $password = $data['password'] ?? null;
        unset($data['password']);
        $this->settings->save($data, is_string($password) ? $password : null);
        // Les workers relisent la configuration au redémarrage.
        Artisan::call('queue:restart');

        $this->audit->log('platform.mail_settings_updated', null, [
            ...array_diff_key($data, ['username' => true]),
            'password_changed' => is_string($password) && $password !== '',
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
        /** @var User $user */
        $user = $request->user();
        $user->notify(new SmtpTestNotification);
        $this->audit->log('platform.mail_test_sent', $user);

        return back()->with('success', 'E-mail de test mis en file d\'attente vers '.$user->email.($this->settings->isEffectivelySandbox() ? ' (bac à sable : visible dans Mailpit ou le journal).' : '.'));
    }
}
