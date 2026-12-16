<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Actions;

use App\Models\User;
use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\CashMovements\Enums\MovementStatus;
use App\Modules\CashMovements\Enums\MovementType;
use App\Modules\CashMovements\Enums\PaymentMethod;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\CashMovements\Models\CashTransfer;
use App\Modules\CashMovements\Services\CashSessionBalanceGuard;
use App\Modules\CashMovements\Services\MovementNumberGenerator;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use App\Modules\Core\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Transfert d'espèces entre caisses de la même entreprise (R-MOV-11).
 */
final readonly class TransferCashBetweenRegisters
{
    public function __construct(
        private AuditLogger $audit,
        private MovementNumberGenerator $numbers,
        private CashSessionBalanceGuard $balanceGuard,
    ) {}

    /**
     * @param  array{amount: int, note?: string|null}  $data
     */
    public function handle(CashRegister $from, CashRegister $to, User $user, array $data): CashTransfer
    {
        return DB::transaction(function () use ($from, $to, $user, $data): CashTransfer {
            if ($from->id === $to->id) {
                throw BusinessRuleViolation::of('R-MOV-11', 'to_register', 'Choisissez une caisse de destination différente.');
            }
            if ($from->company_id !== $to->company_id) {
                throw BusinessRuleViolation::of('R-MOV-11', 'to_register', 'Le transfert n\'est possible qu\'au sein de la même entreprise.');
            }
            if ($from->currency !== $to->currency) {
                throw BusinessRuleViolation::of('R-MOV-11', 'to_register', 'Les deux caisses doivent partager la même devise.');
            }

            // Deadlock : verrouiller les caisses dans un ordre UUID stable.
            $ordered = CashRegister::query()
                ->whereIn('id', [$from->id, $to->id])
                ->orderBy('uuid')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            /** @var CashRegister $source */
            $source = $ordered->get($from->id);
            /** @var CashRegister $destination */
            $destination = $ordered->get($to->id);

            if (! $source->is_active || ! $destination->is_active) {
                throw BusinessRuleViolation::of('R-CAI-03', 'register', 'Une des caisses est désactivée.');
            }

            $amount = Money::of((int) $data['amount'], $source->currency);
            if ($amount->amount <= 0) {
                throw BusinessRuleViolation::of('R-GEN-03', 'amount', 'Le montant doit être strictement positif.');
            }

            $fromSession = $source->openSession()->lockForUpdate()->first();
            $toSession = $destination->openSession()->lockForUpdate()->first();
            if ($fromSession === null || $fromSession->status !== CashSessionStatus::Open) {
                throw BusinessRuleViolation::of('R-MOV-11', 'from_register', 'La caisse source doit avoir une session ouverte.');
            }
            if ($toSession === null || $toSession->status !== CashSessionStatus::Open) {
                throw BusinessRuleViolation::of('R-MOV-11', 'to_register', 'La caisse destination doit avoir une session ouverte.');
            }

            $method = PaymentMethod::Cash;
            $this->balanceGuard->assertAllowed($fromSession, $source, MovementType::Outflow, $method, $amount);
            $this->balanceGuard->assertAllowed($toSession, $destination, MovementType::Inflow, $method, $amount);

            $transfer = new CashTransfer([
                'currency' => $source->currency,
                'amount' => $amount->amount,
                'from_register_id' => $source->id,
                'to_register_id' => $destination->id,
                'from_session_id' => $fromSession->id,
                'to_session_id' => $toSession->id,
                'recorded_by' => $user->id,
                'recorded_at' => now(),
                'note' => RecordCashMovement::normalizeNote($data['note'] ?? null),
            ]);
            $transfer->save();

            $outIds = $this->numbers->next($source, MovementType::Outflow);
            $out = new CashMovement([
                'cash_register_id' => $source->id,
                'cash_session_id' => $fromSession->id,
                'sequence' => $outIds['sequence'],
                'number' => $outIds['number'],
                'type' => MovementType::Outflow,
                'payment_method' => $method,
                'currency' => $source->currency,
                'amount' => $amount->amount,
                'label' => 'Transfert vers '.$destination->code,
                'note' => $transfer->note,
                'status' => MovementStatus::Posted,
                'transfer_id' => $transfer->id,
                'recorded_by' => $user->id,
                'recorded_at' => now(),
            ]);
            $out->save();

            $inIds = $this->numbers->next($destination, MovementType::Inflow);
            $in = new CashMovement([
                'cash_register_id' => $destination->id,
                'cash_session_id' => $toSession->id,
                'sequence' => $inIds['sequence'],
                'number' => $inIds['number'],
                'type' => MovementType::Inflow,
                'payment_method' => $method,
                'currency' => $destination->currency,
                'amount' => $amount->amount,
                'label' => 'Transfert depuis '.$source->code,
                'note' => $transfer->note,
                'status' => MovementStatus::Posted,
                'transfer_id' => $transfer->id,
                'recorded_by' => $user->id,
                'recorded_at' => now(),
            ]);
            $in->save();

            $this->audit->log('cash_transfer.recorded', $transfer, [
                'amount' => $amount->amount,
                'from' => $source->code,
                'to' => $destination->code,
                'out' => $out->number,
                'in' => $in->number,
            ]);

            return $transfer;
        });
    }
}
