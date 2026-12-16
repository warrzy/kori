<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Actions;

use App\Models\User;
use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\CashMovements\Enums\MovementStatus;
use App\Modules\CashMovements\Enums\MovementType;
use App\Modules\CashMovements\Events\CashMovementReversed;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\CashMovements\Policies\CashMovementPolicy;
use App\Modules\CashMovements\Services\CashSessionBalanceGuard;
use App\Modules\CashMovements\Services\MovementNumberGenerator;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Annulation par contre-passation (R-MOV-05) — jamais de suppression.
 */
final readonly class ReverseCashMovement
{
    public function __construct(
        private AuditLogger $audit,
        private MovementNumberGenerator $numbers,
        private CashSessionBalanceGuard $balanceGuard,
        private CashMovementPolicy $policy,
    ) {}

    public function handle(CashMovement $movement, User $user, ?string $note = null): CashMovement
    {
        $reversal = DB::transaction(function () use ($movement, $user, $note): CashMovement {
            // Lecture sans lock pour décider du chemin (transfert vs simple).
            /** @var CashMovement $peek */
            $peek = CashMovement::query()->whereKey($movement->id)->firstOrFail();

            if ($peek->transfer_id !== null) {
                return $this->reverseTransfer($peek, $user, $note);
            }

            // Deadlock : verrouiller la caisse avant le mouvement (ordre stable).
            /** @var CashRegister $register */
            $register = CashRegister::query()->whereKey($peek->cash_register_id)->lockForUpdate()->firstOrFail();

            /** @var CashMovement $original */
            $original = CashMovement::query()->whereKey($peek->id)->lockForUpdate()->firstOrFail();

            $this->assertReversible($original);

            return $this->reverseSingle($original, $register, $user, $note);
        });

        CashMovementReversed::dispatch($reversal, $movement);

        return $reversal;
    }

    private function reverseTransfer(CashMovement $peek, User $user, ?string $note): CashMovement
    {
        // Identifier les jambes avant tout lock, puis verrouiller les caisses par UUID.
        $legRegisterIds = CashMovement::query()
            ->where('transfer_id', $peek->transfer_id)
            ->whereNull('reverses_id')
            ->pluck('cash_register_id')
            ->unique()
            ->all();

        if ($legRegisterIds === []) {
            throw BusinessRuleViolation::of('R-MOV-11', 'movement', 'Transfert introuvable ou déjà contre-passé.');
        }

        $registers = CashRegister::query()
            ->whereIn('id', $legRegisterIds)
            ->orderBy('uuid')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $siblings = CashMovement::query()
            ->where('transfer_id', $peek->transfer_id)
            ->whereNull('reverses_id')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
        $siblings->load('register');

        /** @var CashMovement|null $original */
        $original = $siblings->firstWhere('id', $peek->id);
        if ($original === null) {
            throw BusinessRuleViolation::of('R-MOV-05', 'movement', 'Ce mouvement a déjà été contre-passé.');
        }
        $this->assertReversible($original);

        $posted = $siblings->filter(fn (CashMovement $leg) => $leg->isPosted())->values();

        if ($posted->isEmpty()) {
            throw BusinessRuleViolation::of('R-MOV-05', 'movement', 'Ce transfert a déjà été contre-passé.');
        }

        // Transfert intact : les 2 jambes doivent être contre-passées ensemble.
        // Legacy half-reversed : une seule jambe posted → réparation unitaire autorisée.
        if ($siblings->count() === 2 && $posted->count() === 2) {
            $toReverse = $posted;
        } elseif ($posted->count() === 1) {
            $toReverse = $posted;
        } else {
            throw BusinessRuleViolation::of(
                'R-MOV-11',
                'movement',
                'Transfert incomplet : la contre-passation unitaire est refusée.',
            );
        }

        // Autorisation sur chaque jambe (autre caisse incluse).
        foreach ($toReverse as $leg) {
            if (! $this->policy->reverse($user, $leg)) {
                throw new AuthorizationException('Vous n\'êtes pas autorisé à contre-passer la jambe liée de ce transfert.');
            }
        }

        $reversals = [];
        foreach ($toReverse as $leg) {
            /** @var CashRegister $register */
            $register = $registers->get($leg->cash_register_id);
            $reversals[] = $this->reverseSingle($leg, $register, $user, $note);
        }

        foreach ($reversals as $reversal) {
            if ($reversal->reverses_id === $original->id) {
                return $reversal;
            }
        }

        return $reversals[0];
    }

    private function assertReversible(CashMovement $original): void
    {
        if (! $original->isPosted()) {
            throw BusinessRuleViolation::of('R-MOV-05', 'movement', 'Ce mouvement a déjà été contre-passé.');
        }
        if ($original->reverses_id !== null) {
            throw BusinessRuleViolation::of('R-MOV-05', 'movement', 'Une écriture de contre-passation ne peut pas être contre-passée.');
        }
    }

    private function reverseSingle(
        CashMovement $original,
        CashRegister $register,
        User $user,
        ?string $note,
    ): CashMovement {
        $opposite = $original->type === MovementType::Inflow ? MovementType::Outflow : MovementType::Inflow;
        $sessionId = $original->cash_session_id;

        if ($original->payment_method->affectsCashSessionBalance()) {
            $session = $register->openSession()->lockForUpdate()->first();
            if ($session === null || $session->id !== $original->cash_session_id) {
                throw BusinessRuleViolation::of(
                    'R-MOV-05',
                    'movement',
                    'La contre-passation d\'un mouvement espèces exige que la même session soit encore ouverte.',
                );
            }
            if ($session->status !== CashSessionStatus::Open) {
                throw BusinessRuleViolation::of('R-MOV-06', 'session', 'La session n\'est plus ouverte.');
            }
            $this->balanceGuard->assertReversalAllowed($session, $register, $original);
        } else {
            // Non-cash : autorisé même si la session d'origine est fermée ; on détache alors.
            // lockForUpdate : évite de rattacher une contre-passation à une session
            // qui se ferme en parallèle.
            if ($sessionId !== null) {
                $session = CashSession::query()->whereKey($sessionId)->lockForUpdate()->first();
                if ($session === null || $session->status !== CashSessionStatus::Open) {
                    $sessionId = null;
                }
            }
        }

        $ids = $this->numbers->next($register, $opposite);
        $reversal = new CashMovement([
            'cash_register_id' => $register->id,
            'cash_session_id' => $sessionId,
            'sequence' => $ids['sequence'],
            'number' => $ids['number'],
            'type' => $opposite,
            'payment_method' => $original->payment_method,
            'currency' => $original->currency,
            'amount' => $original->amount,
            'label' => 'Contre-passation '.$original->number,
            'note' => RecordCashMovement::normalizeNote($note) ?? 'Contre-passation de '.$original->number,
            'status' => MovementStatus::Posted,
            'category_id' => $original->category_id,
            'party_id' => $original->party_id,
            'transfer_id' => $original->transfer_id,
            'reverses_id' => $original->id,
            'recorded_by' => $user->id,
            'recorded_at' => now(),
        ]);
        $reversal->save();

        $original->forceFill([
            'status' => MovementStatus::Reversed,
            'reversed_by_id' => $reversal->id,
        ])->save();

        $this->audit->log('cash_movement.reversed', $original, [
            'number' => $original->number,
            'reversal' => $reversal->number,
            'amount' => $original->amount,
            'transfer_id' => $original->transfer_id,
        ]);

        return $reversal;
    }
}
