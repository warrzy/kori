<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Enums\PlanFeature;
use App\Modules\Billing\Enums\PlanLimit;
use App\Modules\Billing\Models\Plan;
use App\Modules\Core\Enums\Currency;
use App\Modules\Platform\Services\PlatformAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Offres commerciales entièrement configurables (R-ABO-03, R-ABO-04, R-ABO-08). Pas de suppression : désactivation.
 */
final class PlanController extends Controller
{
    public function __construct(private readonly PlatformAudit $audit) {}

    public function index(): Response
    {
        return Inertia::render('Platform/Plans', [
            'plans' => Plan::query()->withCount('subscriptions')->orderBy('sort_order')->get()
                ->map(fn (Plan $p) => [...$p->toPresentation(), 'subscriptions' => (int) $p->getAttribute('subscriptions_count')])->all(),
            'limits' => array_map(fn (PlanLimit $l) => ['value' => $l->value, 'label' => $l->label()], PlanLimit::cases()),
            'features' => array_map(fn (PlanFeature $f) => ['value' => $f->value, 'label' => $f->label()], PlanFeature::cases()),
            'currencies' => Currency::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $plan = Plan::query()->create($this->validated($request));
        $this->audit->log('platform.plan_created', $plan);

        return back()->with('success', 'Offre « '.$plan->name.' » créée.');
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $plan->update($this->validated($request, $plan));
        $this->audit->log('platform.plan_updated', $plan, ['changes' => array_keys($plan->getChanges())]);

        return back()->with('success', 'Offre « '.$plan->name.' » mise à jour.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Plan $plan = null): array
    {
        $rules = [
            'code' => ['required', 'string', 'regex:/^[a-z0-9-]{2,40}$/', Rule::unique('plans', 'code')->ignore($plan?->id)],
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'currency' => ['required', Rule::enum(Currency::class)],
            'monthly_price' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'yearly_price' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'is_active' => ['required', 'boolean'],
            'is_public' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:1000'],
            'limits' => ['required', 'array'],
            'features' => ['required', 'array'],
        ];
        foreach (PlanLimit::cases() as $l) {
            $rules['limits.'.$l->value] = ['nullable', 'integer', 'min:0', 'max:1000000'];
        }
        foreach (PlanFeature::cases() as $f) {
            $rules['features.'.$f->value] = ['required', 'boolean'];
        }

        $data = $request->validate($rules, [
            'code.regex' => 'Le code ne contient que des minuscules, chiffres et tirets.',
        ], ['code' => 'code', 'name' => 'nom', 'monthly_price' => 'tarif mensuel', 'yearly_price' => 'tarif annuel', 'trial_days' => 'durée d\'essai']);

        $data['limits'] = array_map(fn ($v) => $v === null || $v === '' ? null : (int) $v, array_intersect_key((array) $data['limits'], array_flip(array_map(fn (PlanLimit $l) => $l->value, PlanLimit::cases()))));
        $data['features'] = array_map(fn ($v) => (bool) $v, array_intersect_key((array) $data['features'], array_flip(array_map(fn (PlanFeature $f) => $f->value, PlanFeature::cases()))));

        return $data;
    }
}
