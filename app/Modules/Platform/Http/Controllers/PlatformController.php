<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Billing\Enums\BillingCycle;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionPayment;
use App\Modules\Billing\Services\PlanLimits;
use App\Modules\Billing\Services\SubscriptionManager;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Core\Enums\Currency;
use App\Modules\Core\Support\Money;
use App\Modules\Hardware\Models\PosTerminal;
use App\Modules\Platform\Models\PlatformAuditLog;
use App\Modules\Platform\Models\PlatformSetting;
use App\Modules\Platform\Services\PlatformAudit;
use App\Modules\Platform\Services\PlatformMonitor;
use App\Modules\Platform\Services\PlatformStats;
use App\Modules\Tenancy\Models\Company;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Administration centrale (R-PLA-01 à R-PLA-04). Compteurs uniquement, aucune donnée financière client.
 */
final class PlatformController extends Controller
{
    public function __construct(private readonly PlatformAudit $audit) {}

    public function dashboard(PlatformStats $stats, PlatformMonitor $monitor): Response
    {
        return Inertia::render('Platform/Dashboard', [
            'counters' => $stats->counters(),
            'signups' => $stats->signupsByDay(),
            'services' => $monitor->services(),
            'queue' => ['pending' => $monitor->queueSize(), 'failed' => $monitor->failedJobs()],
            'mail' => $monitor->mailStats(),
            'activity' => PlatformAuditLog::query()->with('user')->latest('id')->limit(8)->get()->map(fn (PlatformAuditLog $l) => self::auditRow($l))->all(),
            'recentCompanies' => Company::query()->latest('id')->limit(5)->get()->map(fn (Company $c) => ['uuid' => $c->uuid, 'name' => $c->name, 'country' => $c->country->value, 'status' => $c->status, 'created_at' => $c->created_at->toIso8601String()])->all(),
            'revenue' => null, // aucun prestataire de paiement connecté (R-ABO-07) : état vide explicite
        ]);
    }

    public function companies(Request $request, PlanLimits $plans): Response
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', 'in:active,suspended']]);
        $query = Company::query()->orderByDesc('id');
        if (! empty($filters['q'])) {
            $query->where('name', 'ilike', '%'.str_replace(['%', '_'], ['\\%', '\\_'], (string) $filters['q']).'%');
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $page = $query->paginate(20)->withQueryString()->through(function (Company $c) use ($plans) {
            $subscription = $plans->currentSubscription($c);

            return [
                'uuid' => $c->uuid,
                'name' => $c->name,
                'country' => $c->country->label(),
                'currency' => $c->currency->value,
                'status' => $c->status,
                'suspension_reason' => $c->suspension_reason,
                'created_at' => $c->created_at->toIso8601String(),
                'users' => Membership::query()->where('company_id', $c->id)->where('is_active', true)->count(),
                'registers' => CashRegister::query()->withoutGlobalScopes()->where('company_id', $c->id)->count(),
                'terminals' => PosTerminal::query()->withoutGlobalScopes()->where('company_id', $c->id)->count(),
                'subscription' => $subscription?->toPresentation(),
            ];
        });

        return Inertia::render('Platform/Companies', [
            'companies' => $page,
            'filters' => ['q' => $filters['q'] ?? null, 'status' => $filters['status'] ?? null],
            'plans' => Plan::query()->where('is_active', true)->orderBy('sort_order')->get(['uuid', 'name', 'code'])->toArray(),
        ]);
    }

    public function suspend(Request $request, Company $company, SubscriptionManager $manager): RedirectResponse
    {
        $reason = (string) $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']], [], ['reason' => 'motif'])['reason'];
        $manager->suspend($company, $reason);
        $this->audit->log('platform.company_suspended', $company, ['reason' => $reason]);

        return back()->with('success', $company->name.' est suspendue.');
    }

    public function reactivate(Company $company, SubscriptionManager $manager): RedirectResponse
    {
        $manager->reactivate($company);
        $this->audit->log('platform.company_reactivated', $company);

        return back()->with('success', $company->name.' est réactivée.');
    }

    public function assignPlan(Request $request, Company $company, SubscriptionManager $manager): RedirectResponse
    {
        $data = $request->validate(['plan' => ['required', 'uuid'], 'billing_cycle' => ['required', Rule::enum(BillingCycle::class)]]);
        /** @var Plan $plan */
        $plan = Plan::query()->where('uuid', $data['plan'])->firstOrFail();
        $manager->assign($company, $plan, BillingCycle::from((string) $data['billing_cycle']));
        $this->audit->log('platform.plan_assigned', $company, ['plan' => $plan->code, 'cycle' => $data['billing_cycle']]);

        return back()->with('success', 'Offre « '.$plan->name.' » attribuée à '.$company->name.'.');
    }

    public function recordPaymentProof(Request $request, Company $company, SubscriptionManager $manager): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'currency' => ['nullable', 'string', 'size:3', Rule::enum(Currency::class)],
            'provider' => ['nullable', 'string', 'max:40'],
            'provider_reference' => ['nullable', 'string', 'max:120'],
        ], [], ['amount' => 'montant', 'currency' => 'devise', 'provider_reference' => 'référence']);

        try {
            $payment = $manager->recordPaymentProof($company, $data);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        }

        $this->audit->log('platform.payment_proof_recorded', $company, [
            'payment' => $payment->uuid,
            'amount' => $payment->amount,
        ]);

        return back()->with('success', 'Justificatif de paiement enregistré pour '.$company->name.'.');
    }

    public function users(Request $request): Response
    {
        $q = (string) ($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '');
        $query = User::query()->withCount(['memberships' => fn ($m) => $m->where('is_active', true)])->orderByDesc('id');
        if ($q !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
            $query->where(fn ($w) => $w->where('name', 'ilike', $like)->orWhere('email', 'ilike', $like));
        }

        return Inertia::render('Platform/Users', [
            'users' => $query->paginate(25)->withQueryString()->through(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'verified' => $u->email_verified_at !== null,
                'platform_admin' => $u->is_platform_admin,
                'two_factor' => $u->hasTwoFactorEnabled(),
                'companies' => (int) $u->getAttribute('memberships_count'),
                'created_at' => $u->created_at->toIso8601String(),
            ]),
            'filters' => ['q' => $q],
        ]);
    }

    public function subscriptions(): Response
    {
        $rows = Subscription::query()->withoutGlobalScopes()->with('plan')->latest('id')->paginate(25);
        $companies = Company::query()->whereIn('id', collect($rows->items())->pluck('company_id'))->pluck('name', 'id');

        return Inertia::render('Platform/Subscriptions', [
            'subscriptions' => $rows->through(fn (Subscription $s) => [...$s->toPresentation(), 'company' => $companies[$s->company_id] ?? '—']),
            'statuses' => SubscriptionStatus::options(),
        ]);
    }

    public function payments(): Response
    {
        return Inertia::render('Platform/Payments', [
            'payments' => SubscriptionPayment::query()->withoutGlobalScopes()->latest('id')->paginate(25)->through(fn (SubscriptionPayment $p) => [
                'uuid' => $p->uuid,
                'amount' => Money::of($p->amount, $p->currency),
                'status' => $p->status,
                'provider' => $p->provider,
                'paid_at' => $p->paid_at?->toIso8601String(),
            ]),
            'providerConnected' => false, // R-ABO-07
        ]);
    }

    public function settings(): Response
    {
        return Inertia::render('Platform/Settings', [
            'settings' => [
                'default_plan' => PlatformSetting::query()->where('key', 'billing.default_plan')->value('value') ?? config('kori.billing.default_plan'),
                'grace_days' => PlatformSetting::query()->where('key', 'billing.grace_days')->value('value') ?? config('kori.billing.grace_days'),
            ],
            'plans' => Plan::query()->orderBy('sort_order')->get(['code', 'name'])->toArray(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'default_plan' => ['required', 'string', Rule::exists('plans', 'code')],
            'grace_days' => ['required', 'integer', 'min:0', 'max:90'],
        ], [], ['default_plan' => 'offre par défaut', 'grace_days' => 'délai de grâce']);

        foreach (['billing.default_plan' => $data['default_plan'], 'billing.grace_days' => (int) $data['grace_days']] as $key => $value) {
            PlatformSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        $this->audit->log('platform.settings_updated', null, $data);

        return back()->with('success', 'Paramètres de la plateforme enregistrés.');
    }

    public function audit(): Response
    {
        return Inertia::render('Platform/Audit', [
            'logs' => PlatformAuditLog::query()->with('user')->latest('id')->paginate(30)->through(fn (PlatformAuditLog $l) => self::auditRow($l)),
        ]);
    }

    public function monitoring(PlatformMonitor $monitor): Response
    {
        return Inertia::render('Platform/Monitoring', [
            'services' => $monitor->services(),
            'queue' => ['pending' => $monitor->queueSize(), 'failed' => $monitor->failedJobs()],
            'mail' => $monitor->mailStats(),
            'release' => (string) (config('kori.release') ?: 'inconnue'),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function auditRow(PlatformAuditLog $l): array
    {
        return [
            'id' => $l->id,
            'action' => $l->action,
            'subject' => $l->subject_label,
            'user' => $l->user?->email,
            'ip' => $l->ip_address,
            'created_at' => $l->created_at->toIso8601String(),
        ];
    }
}
