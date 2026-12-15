<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Billing\Services\PlanLimits;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Support\Money;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Hardware\Actions\ManageTerminals;
use App\Modules\Hardware\Actions\OpenCashDrawer;
use App\Modules\Hardware\Contracts\HardwareManagerInterface;
use App\Modules\Hardware\Enums\PaperWidth;
use App\Modules\Hardware\Escpos\TicketRenderer;
use App\Modules\Hardware\Models\CashDrawerOpening;
use App\Modules\Hardware\Models\PosTerminal;
use App\Modules\Hardware\Models\PosTerminalEvent;
use App\Modules\Hardware\Services\BarcodeValidator;
use App\Modules\Hardware\Services\HardwareSimulator;
use App\Modules\Hardware\Services\SessionReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Terminaux de caisse, simulateur matériel, tiroir-caisse et rapports X/Z (fondations POS).
 */
final class HardwareController extends Controller
{
    public function __construct(private readonly CurrentCompany $current) {}

    public function terminals(PlanLimits $plans): Response
    {
        abort_unless($this->current->can(Permission::TerminalsManage), 403);

        return Inertia::render('Hardware/Terminals', [
            'terminals' => PosTerminal::query()->with(['register', 'peripherals'])->orderByDesc('id')->get()->map(fn (PosTerminal $t) => $t->toPresentation())->all(),
            'registers' => CashRegister::query()->active()->orderBy('code')->get(['uuid', 'code', 'name'])->toArray(),
            'usage' => $plans->usageSummary($this->current->getOrFail())['terminals'],
            'newCode' => session('terminal_code'),
        ]);
    }

    public function showTerminal(PosTerminal $terminal): Response
    {
        abort_unless($this->current->can(Permission::TerminalsManage), 403);

        return Inertia::render('Hardware/Terminal', [
            'terminal' => $terminal->load(['register', 'peripherals'])->toPresentation(),
            'events' => PosTerminalEvent::query()->where('pos_terminal_id', $terminal->id)->latest('id')->limit(50)->get()
                ->map(fn (PosTerminalEvent $e) => ['type' => $e->type, 'payload' => $e->payload, 'created_at' => $e->created_at->toIso8601String()])->all(),
            'newCode' => session('terminal_code'),
        ]);
    }

    public function storeTerminal(Request $request, ManageTerminals $action): RedirectResponse
    {
        abort_unless($this->current->can(Permission::TerminalsManage), 403);
        $data = $request->validate(['name' => ['required', 'string', 'min:2', 'max:100'], 'register' => ['nullable', 'uuid']], [], ['name' => 'nom', 'register' => 'caisse']);
        $register = ! empty($data['register']) ? CashRegister::query()->where('uuid', $data['register'])->firstOrFail() : null;
        /** @var User $user */
        $user = $request->user();
        $result = $action->create((string) $data['name'], $register, $user);

        return to_route('hardware.terminals.show', $result['terminal'])->with('terminal_code', $result['code'])
            ->with('success', 'Terminal créé. Saisissez le code d\'activation sur l\'appareil (valable 30 minutes).');
    }

    public function regenerate(Request $request, PosTerminal $terminal, ManageTerminals $action): RedirectResponse
    {
        abort_unless($this->current->can(Permission::TerminalsManage), 403);
        /** @var User $user */
        $user = $request->user();

        return back()->with('terminal_code', $action->regenerateCode($terminal, $user))->with('success', 'Nouveau code d\'activation généré.');
    }

    public function revoke(Request $request, PosTerminal $terminal, ManageTerminals $action): RedirectResponse
    {
        abort_unless($this->current->can(Permission::TerminalsManage), 403);
        $reason = (string) $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']], [], ['reason' => 'motif'])['reason'];
        /** @var User $user */
        $user = $request->user();
        $action->revoke($terminal, $user, $reason);

        return back()->with('success', 'Terminal révoqué : il ne peut plus se connecter.');
    }

    public function simulator(HardwareSimulator $simulator): Response
    {
        $this->authorizeSimulator();

        return Inertia::render('Hardware/Simulator', [
            'state' => $simulator->state(),
            'registers' => CashRegister::query()->active()->orderBy('code')->get(['uuid', 'code', 'name'])->toArray(),
            'openings' => CashDrawerOpening::query()->with('user')->latest('id')->limit(10)->get()->map(fn (CashDrawerOpening $o) => [
                'reason' => CashDrawerOpening::REASONS[$o->reason] ?? $o->reason,
                'justification' => $o->justification,
                'result' => $o->result,
                'user' => $o->user->name,
                'simulated' => $o->simulated,
                'created_at' => $o->created_at->toIso8601String(),
            ])->all(),
            'can' => ['drawer' => $this->current->can(Permission::DrawerOpenManual)],
        ]);
    }

    /** Simulation de pannes et d'événements (imprimante, papier, réseau, paiement, balance, scan). */
    public function updateSimulator(Request $request, HardwareSimulator $simulator, HardwareManagerInterface $hardware): RedirectResponse
    {
        $this->authorizeSimulator();
        $data = $request->validate([
            'printer_online' => ['sometimes', 'boolean'],
            'paper' => ['sometimes', 'boolean'],
            'network' => ['sometimes', 'boolean'],
            'drawer_open' => ['sometimes', 'boolean'],
            'payment_scenario' => ['sometimes', 'in:approve,decline,pending,expire'],
            'scale_grams' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:300000'],
            'scan' => ['sometimes', 'string', 'max:128'],
            'display' => ['sometimes', 'array', 'max:8'],
            'display.*' => ['string', 'max:40'],
            'reset' => ['sometimes', 'boolean'],
        ]);

        if (! empty($data['reset'])) {
            $simulator->reset();

            return back()->with('success', 'Simulateur réinitialisé.');
        }
        if (isset($data['scan'])) {
            $code = $hardware->scanner()->decode((string) $data['scan']);
            $scans = (array) $simulator->state()['scans'];
            array_unshift($scans, ['raw' => $data['scan'], 'code' => $code, 'valid' => $code !== null, 'variable' => $code !== null ? BarcodeValidator::parseVariableMeasure($code) : null, 'at' => now()->toIso8601String()]);
            $simulator->update(['scans' => array_slice($scans, 0, 10)]);
            unset($data['scan']);
        }
        if (isset($data['display'])) {
            $hardware->customerDisplay()->show(array_values((array) $data['display']));
            unset($data['display']);
        }
        if ($data !== []) {
            $simulator->update($data);
        }

        return back();
    }

    public function openDrawer(Request $request, CashRegister $register, OpenCashDrawer $action): RedirectResponse
    {
        abort_unless($this->current->can(Permission::DrawerOpenManual), 403);
        Gate::authorize('view', $register);
        $justification = (string) ($request->validate(['justification' => ['required', 'string', 'max:500']], [], ['justification' => 'justification'])['justification']);
        /** @var User $user */
        $user = $request->user();
        $result = $action->manual($register, $user, $justification);

        return back()->with($result->isOk() ? 'success' : 'error', $result->message ?? $result->status->label());
    }

    /** Rapport X (session ouverte) ou Z (clôturée) : aperçu, impression virtuelle, ESC/POS. */
    public function report(Request $request, CashSession $session, SessionReport $reports, TicketRenderer $renderer): Response
    {
        $session->load(['register', 'opener', 'closer', 'validator']);
        Gate::authorize('view', $session);
        $width = PaperWidth::from((int) $request->integer('width', 80) === 58 ? 58 : 80);
        $type = $session->isOpen() ? 'x' : 'z';
        $ticket = $reports->ticket($session, $this->current->getOrFail(), $type);

        return Inertia::render('Hardware/Report', [
            'session' => ['uuid' => $session->uuid, 'reference' => $session->reference(), 'status' => $session->status->value],
            'type' => $type,
            'width' => $width->value,
            'preview' => $renderer->preview($ticket, $width),
            'escpos' => base64_encode($renderer->escpos($ticket, $width)),
            'can' => ['reprint' => $this->current->can(Permission::TicketReprint)],
        ]);
    }

    public function printReport(Request $request, CashSession $session, SessionReport $reports, HardwareManagerInterface $hardware): RedirectResponse
    {
        $session->load(['register', 'opener', 'closer', 'validator']);
        Gate::authorize('view', $session);
        $data = $request->validate(['width' => ['required', 'in:58,80'], 'duplicate' => ['sometimes', 'boolean']]);
        $duplicate = (bool) ($data['duplicate'] ?? false);
        abort_if($duplicate && ! $this->current->can(Permission::TicketReprint), 403);

        $ticket = $reports->ticket($session, $this->current->getOrFail(), $session->isOpen() ? 'x' : 'z');
        // Réimpression : mention DUPLICATA et jamais d'ouverture du tiroir.
        $result = $hardware->printer()->print($duplicate ? $ticket->asDuplicate() : $ticket, PaperWidth::from((int) $data['width']));

        return back()->with($result->isOk() ? 'success' : 'error', $result->message ?? $result->status->label());
    }

    /** Démonstration du terminal de paiement simulé (aucun prestataire réel). */
    public function simulatePayment(Request $request, HardwareManagerInterface $hardware): RedirectResponse
    {
        $this->authorizeSimulator();
        $data = $request->validate(['amount' => ['required', 'integer', 'min:1', 'max:999999999']]);
        $terminal = $hardware->paymentTerminal();
        $reference = $terminal->request(Money::of((int) $data['amount'], $this->current->getOrFail()->currency), (string) Str::uuid());
        $status = $terminal->status($reference);

        return back()->with($status->value === 'confirmed' ? 'success' : 'warning', 'Paiement simulé '.$reference.' : '.$status->label().'.');
    }

    /** Simulateur : interdit en production (aucun matériel virtuel ne doit y servir). */
    private function authorizeSimulator(): void
    {
        abort_if(app()->isProduction(), 404);
        abort_unless($this->current->can(Permission::PrinterTest) || $this->current->can(Permission::SessionsOperate), 403);
    }
}
