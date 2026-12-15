<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Hardware\Actions\ManageTerminals;
use App\Modules\Hardware\Actions\OpenCashDrawer;
use App\Modules\Hardware\Enums\PaperWidth;
use App\Modules\Hardware\Escpos\TicketRenderer;
use App\Modules\Hardware\Models\PosTerminal;
use App\Modules\Hardware\Services\SessionReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * API v1 matériel. Deux familles de routes :
 *  - utilisateur (jeton utilisateur + X-Company) : terminaux, tiroir, rapports X/Z ;
 *  - terminal (jeton de terminal) : appairage, configuration, battement, événements.
 */
final class TerminalApiController extends Controller
{
    public function __construct(private readonly CurrentCompany $current) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($this->current->can(Permission::TerminalsManage), 403);
        $query = PosTerminal::query()->with(['register', 'peripherals'])->orderByDesc('id');
        if (is_string($status = $request->query('status')) && $status !== '') {
            $query->where('status', $status);
        }

        return ApiResponse::paginated($query->paginate(ApiResponse::perPage($request->query('per_page'))), fn (PosTerminal $t) => $t->toPresentation());
    }

    public function store(Request $request, ManageTerminals $action): JsonResponse
    {
        abort_unless($this->current->can(Permission::TerminalsManage), 403);
        $data = $request->validate(['name' => ['required', 'string', 'min:2', 'max:100'], 'register' => ['nullable', 'uuid']], [], ['name' => 'nom', 'register' => 'caisse']);
        $register = ! empty($data['register']) ? CashRegister::query()->where('uuid', $data['register'])->firstOrFail() : null;
        /** @var User $user */
        $user = $request->user();
        $result = $action->create((string) $data['name'], $register, $user);

        // Le code d'activation n'est renvoyé qu'à la création ; il n'est stocké que haché.
        return ApiResponse::item(array_merge($result['terminal']->load(['register', 'peripherals'])->toPresentation(), ['activation_code' => $result['code']]), 201);
    }

    public function revoke(Request $request, PosTerminal $terminal, ManageTerminals $action): JsonResponse
    {
        abort_unless($this->current->can(Permission::TerminalsManage), 403);
        $reason = (string) $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']], [], ['reason' => 'motif'])['reason'];
        /** @var User $user */
        $user = $request->user();
        $action->revoke($terminal, $user, $reason);

        return ApiResponse::message('Terminal révoqué.');
    }

    public function openDrawer(Request $request, CashRegister $register, OpenCashDrawer $action): JsonResponse
    {
        abort_unless($this->current->can(Permission::DrawerOpenManual), 403);
        Gate::authorize('view', $register);
        $data = $request->validate(['justification' => ['required', 'string', 'max:500']]);
        /** @var User $user */
        $user = $request->user();
        $result = $action->manual($register, $user, (string) $data['justification']);

        return ApiResponse::item($result->toArray());
    }

    public function report(Request $request, CashSession $session, SessionReport $reports, TicketRenderer $renderer): JsonResponse
    {
        $session->load(['register', 'opener', 'closer', 'validator']);
        Gate::authorize('view', $session);
        $width = $request->integer('width', 80) === 58 ? PaperWidth::Mm58 : PaperWidth::Mm80;
        $type = $session->isOpen() ? 'x' : 'z';
        $ticket = $reports->ticket($session, $this->current->getOrFail(), $type);

        return ApiResponse::item([
            'type' => $type,
            'width' => $width->value,
            'preview' => $renderer->preview($ticket, $width),
            'escpos_base64' => base64_encode($renderer->escpos($ticket, $width)),
        ]);
    }

    /** Appairage d'un appareil (public, limité en fréquence). */
    public function pair(Request $request, ManageTerminals $action): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'size:8'],
            'os' => ['nullable', 'string', 'max:60'],
            'app_version' => ['nullable', 'string', 'max:30'],
            'agent_version' => ['nullable', 'string', 'max:30'],
            'serial_number' => ['nullable', 'string', 'max:100'],
        ], [], ['code' => 'code d\'activation']);
        $result = $action->pair((string) $data['code'], $data);

        return ApiResponse::item(['token' => $result['token'], 'terminal' => $result['terminal']->load(['register', 'peripherals'])->toPresentation()], 201);
    }

    public function config(Request $request): JsonResponse
    {
        /** @var PosTerminal $terminal */
        $terminal = $request->user();
        $company = $this->current->getOrFail();

        return ApiResponse::item([
            'terminal' => $terminal->load(['register', 'peripherals'])->toPresentation(),
            'company' => ['uuid' => $company->uuid, 'name' => $company->name, 'currency' => $company->currency->value, 'timezone' => $company->timezone],
            'offline' => [
                // R-OFF-02 : aucun mouvement financier hors ligne au LOT 01.2 (ventes hors ligne : LOT 09).
                'financial_operations' => false,
                'max_offline_hours' => null,
            ],
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function heartbeat(Request $request, ManageTerminals $action): JsonResponse
    {
        $data = $request->validate([
            'app_version' => ['nullable', 'string', 'max:30'],
            'agent_version' => ['nullable', 'string', 'max:30'],
            'peripherals' => ['nullable', 'array', 'max:20'],
            'peripherals.*.uuid' => ['required', 'uuid'],
            'peripherals.*.status' => ['required', 'string', 'in:ok,failed,uncertain,unsupported,paper_out,offline'],
        ]);
        /** @var PosTerminal $terminal */
        $terminal = $request->user();
        $action->heartbeat($terminal, $data);

        return ApiResponse::item(['status' => $terminal->status, 'server_time' => now()->toIso8601String()]);
    }

    public function events(Request $request, ManageTerminals $action): JsonResponse
    {
        $data = $request->validate([
            'events' => ['required', 'array', 'min:1', 'max:100'],
            'events.*.type' => ['required', 'string', 'regex:/^[a-z_.]{3,60}$/'],
            'events.*.payload' => ['nullable', 'array'],
        ]);
        /** @var PosTerminal $terminal */
        $terminal = $request->user();
        foreach ($data['events'] as $event) {
            $payload = isset($event['payload']) ? array_slice((array) $event['payload'], 0, 20, true) : null;
            $action->event($terminal, 'device.'.$event['type'], null, $payload);
        }

        return ApiResponse::message(count($data['events']).' événement(s) enregistré(s).');
    }
}
