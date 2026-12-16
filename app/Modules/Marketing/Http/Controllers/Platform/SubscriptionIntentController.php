<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Modules\Marketing\Actions\ManageSubscriptionIntent;
use App\Modules\Marketing\Models\SubscriptionIntent;
use App\Modules\Platform\Services\PlatformAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

/** CRM Super Admin — intentions de souscription (validation manuelle → activation). */
final class SubscriptionIntentController extends Controller
{
    public function __construct(
        private readonly ManageSubscriptionIntent $manager,
        private readonly PlatformAudit $audit,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:submitted,acknowledged,validated,activated,rejected,in_progress'],
        ]);

        $query = SubscriptionIntent::query()->latest('id');
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        } else {
            $query->whereIn('status', ['submitted', 'acknowledged', 'validated']);
        }

        return Inertia::render('Platform/Site/SubscriptionIntents', [
            'intents' => $query->paginate(25)->withQueryString()->through(fn (SubscriptionIntent $i) => [
                'uuid' => $i->uuid,
                'company_name' => $i->company_name,
                'email' => $i->email,
                'plan_code' => $i->plan_code,
                'billing_cycle' => $i->billing_cycle,
                'status' => $i->status,
                'admin_note' => $i->admin_note,
                'created_at' => $i->created_at?->toIso8601String(),
                'acknowledged_at' => $i->acknowledged_at?->toIso8601String(),
                'validated_at' => $i->validated_at?->toIso8601String(),
                'activated_at' => $i->activated_at?->toIso8601String(),
            ]),
            'filters' => ['status' => $filters['status'] ?? null],
        ]);
    }

    public function acknowledge(SubscriptionIntent $intent): RedirectResponse
    {
        return $this->run($intent, 'acknowledge', fn () => $this->manager->sendAck($intent), 'Accusé envoyé.');
    }

    public function remind(SubscriptionIntent $intent): RedirectResponse
    {
        return $this->run($intent, 'remind', fn () => $this->manager->remind($intent), 'Relance envoyée.');
    }

    public function validateIntent(Request $request, SubscriptionIntent $intent): RedirectResponse
    {
        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;

        return $this->run(
            $intent,
            'validate',
            fn () => $this->manager->validate($intent, is_string($note) ? $note : null),
            'Demande validée.',
        );
    }

    public function activate(Request $request, SubscriptionIntent $intent): RedirectResponse
    {
        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;

        return $this->run(
            $intent,
            'activate',
            fn () => $this->manager->activate($intent, is_string($note) ? $note : null),
            'Entreprise activée et offre attribuée.',
        );
    }

    public function reject(Request $request, SubscriptionIntent $intent): RedirectResponse
    {
        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;

        return $this->run(
            $intent,
            'reject',
            fn () => $this->manager->reject($intent, is_string($note) ? $note : null),
            'Demande rejetée.',
        );
    }

    /**
     * @param  callable(): mixed  $callback
     */
    private function run(SubscriptionIntent $intent, string $action, callable $callback, string $success): RedirectResponse
    {
        try {
            $callback();
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['intent' => $e->getMessage()]);
        }

        $this->audit->log('platform.subscription_intent_'.$action, null, [
            'intent' => $intent->uuid,
            'status' => $intent->fresh()?->status,
        ]);

        return back()->with('success', $success);
    }
}
