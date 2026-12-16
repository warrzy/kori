<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\CashMovements\Actions\RecordCashMovement;
use App\Modules\CashMovements\Enums\MovementType;
use App\Modules\CashMovements\Enums\PaymentMethod;
use App\Modules\CashMovements\Policies\CashMovementPolicy;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Sales\Enums\SalePaymentMethod;
use App\Modules\Sales\Enums\SaleStatus;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Services\SaleNumberGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class FinalizeSale
{
    public function __construct(
        private AuditLogger $audit,
        private SaleNumberGenerator $numbers,
        private RecordCashMovement $recordMovement,
        private CurrentCompany $currentCompany,
        private CashMovementPolicy $cashMovements,
    ) {}

    /**
     * @param  array{
     *   payment_method: string,
     *   register_uuid?: string|null
     * }  $data
     */
    public function handle(Sale $sale, User $user, array $data): Sale
    {
        if (! $sale->status->canFinalize()) {
            throw BusinessRuleViolation::of('R-SAL-04', 'status', 'Seule une vente brouillon peut être finalisée.');
        }

        if ($sale->lines()->count() === 0 || $sale->total_amount < 1) {
            throw BusinessRuleViolation::of('R-SAL-01', 'lines', 'La vente doit contenir au moins une ligne avec un montant positif.');
        }

        $method = SalePaymentMethod::from($data['payment_method']);

        return DB::transaction(function () use ($sale, $user, $data, $method): Sale {
            /** @var Sale $locked */
            $locked = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->canFinalize()) {
                return $locked;
            }

            $company = $this->currentCompany->getOrFail();
            $movementId = null;
            $registerId = null;
            $register = null;

            // Verrouiller la caisse avant la séquence VTE (ordre stable : register → sequence).
            if ($method->postsToCashSession()) {
                $registerUuid = (string) ($data['register_uuid'] ?? '');
                if ($registerUuid === '') {
                    throw BusinessRuleViolation::of(
                        'R-SAL-05',
                        'register_uuid',
                        'Une caisse ouverte est obligatoire pour un encaissement espèces.',
                    );
                }

                $register = CashRegister::query()->where('uuid', $registerUuid)->lockForUpdate()->firstOrFail();
                if ($register->company_id !== $locked->company_id) {
                    throw BusinessRuleViolation::of('R-ENT-02', 'register_uuid', 'Caisse introuvable.');
                }

                // Même garde-fou que les mouvements de caisse (R-CAI-05).
                if (! $this->cashMovements->operateOn($user, $register)) {
                    throw BusinessRuleViolation::of(
                        'R-CAI-05',
                        'register_uuid',
                        'Vous n\'êtes pas autorisé à encaisser sur cette caisse.',
                    );
                }

                if ($register->currency !== $locked->currency) {
                    throw BusinessRuleViolation::of(
                        'R-SAL-05',
                        'register_uuid',
                        'La devise de la caisse ne correspond pas à celle de la vente.',
                    );
                }
            }

            $number = $this->numbers->next($company);

            if ($register !== null) {
                $movement = $this->recordMovement->handle($register, $user, [
                    'type' => MovementType::Inflow->value,
                    'payment_method' => PaymentMethod::Cash->value,
                    'amount' => $locked->total_amount,
                    'label' => sprintf('Vente %s', $number),
                    'note' => $locked->customer_label,
                    'client_reference' => (string) Str::uuid7(),
                ]);
                $movementId = $movement->id;
                $registerId = $register->id;
            }

            $locked->fill([
                'status' => SaleStatus::Finalized,
                'number' => $number,
                'payment_method' => $method,
                'finalized_by' => $user->id,
                'finalized_at' => now(),
                'cash_register_id' => $registerId,
                'cash_movement_id' => $movementId,
            ])->save();

            $this->audit->log('sale.finalized', $locked, [
                'number' => $number,
                'payment_method' => $method->value,
            ]);

            return $locked->fresh(['lines', 'creator', 'movement', 'register']);
        });
    }
}
