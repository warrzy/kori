<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Integrations\Models\Integration;
use App\Modules\Integrations\Models\IntegrationDelivery;
use App\Modules\Integrations\Services\WebhookDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Administration des intégrations webhook de l'entreprise (/admin/integrations).
 */
final class IntegrationController extends Controller
{
    /** @var list<string> */
    public const array EVENTS = [
        'cash.session.opened',
        'cash.session.closed',
        'cash.session.validated',
    ];

    public function __construct(private readonly CurrentCompany $current) {}

    public function index(): Response
    {
        abort_unless($this->current->can(Permission::CompanyManage), 403);

        $integrations = Integration::query()->orderByDesc('id')->get()
            ->map(fn (Integration $i) => $i->toPresentation())->all();

        /** @var list<array<string, mixed>> $deliveries */
        $deliveries = [];
        foreach (IntegrationDelivery::query()->with('integration')->latest('id')->limit(30)->get() as $d) {
            /** @var IntegrationDelivery $d */
            $deliveries[] = [
                'uuid' => $d->uuid,
                'event' => $d->event,
                'status' => $d->status,
                'http_status' => $d->http_status,
                'integration' => $d->integration?->name,
                'created_at' => $d->created_at?->toIso8601String(),
                'error' => $d->error,
            ];
        }

        return Inertia::render('Integrations/Index', [
            'integrations' => $integrations,
            'deliveries' => $deliveries,
            'availableEvents' => self::EVENTS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->current->can(Permission::CompanyManage), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'callback_url' => ['required', 'url', 'max:500'],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => ['required', 'string', 'in:'.implode(',', self::EVENTS)],
        ], [], ['name' => 'nom', 'callback_url' => 'URL de rappel', 'events' => 'événements']);

        $plain = Str::random(48);
        $integration = new Integration([
            'name' => $data['name'],
            'callback_url' => $data['callback_url'],
            'secret' => $plain,
            'events' => array_values($data['events']),
            'is_active' => true,
        ]);
        $integration->save();

        return back()->with([
            'success' => 'Intégration créée. Copiez le secret maintenant : il ne sera plus affiché.',
            'integration_secret' => $plain,
            'integration_uuid' => $integration->uuid,
        ]);
    }

    public function rotate(Integration $integration): RedirectResponse
    {
        abort_unless($this->current->can(Permission::CompanyManage), 403);
        $plain = Str::random(48);
        $integration->forceFill(['secret' => $plain])->save();

        return back()->with([
            'success' => 'Secret régénéré. Copiez-le maintenant.',
            'integration_secret' => $plain,
            'integration_uuid' => $integration->uuid,
        ]);
    }

    public function toggle(Request $request, Integration $integration): RedirectResponse
    {
        abort_unless($this->current->can(Permission::CompanyManage), 403);
        $active = (bool) $request->validate(['active' => ['required', 'boolean']])['active'];
        $integration->forceFill(['is_active' => $active])->save();

        return back()->with('success', $active ? 'Intégration activée.' : 'Intégration désactivée.');
    }

    public function test(Integration $integration, WebhookDispatcher $dispatcher): RedirectResponse
    {
        abort_unless($this->current->can(Permission::CompanyManage), 403);
        abort_unless($integration->is_active, 422, 'Intégration inactive.');

        $dispatcher->dispatch($integration, 'cash.session.opened', [
            'message' => 'Événement de test KORI',
        ], $integration->secret);

        return back()->with('success', 'Livraison de test enregistrée.');
    }
}
