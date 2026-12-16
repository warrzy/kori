<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Services;

use App\Modules\Cash\Models\CashSession;
use App\Modules\CashMovements\Enums\MovementStatus;
use App\Modules\CashMovements\Enums\MovementType;
use App\Modules\CashMovements\Enums\PaymentMethod;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\Core\Contracts\DetailedCashFlowProvider;
use App\Modules\Core\Contracts\PaymentReconciliationProvider;
use App\Modules\Core\Support\Money;
use Illuminate\Support\Collection;

/**
 * Contribution des mouvements au solde théorique (R-SES-04, R-MOV-03)
 * et détail clôture / rapprochement (R-CLO-01, R-CLO-04).
 */
final class MovementsCashBalanceProvider implements DetailedCashFlowProvider, PaymentReconciliationProvider
{
    public function key(): string
    {
        return 'movements';
    }

    public function label(): string
    {
        return 'Mouvements espèces';
    }

    public function netFlow(CashSession $session): Money
    {
        return $this->cashInflows($session)->minus($this->cashOutflows($session));
    }

    public function cashInflows(CashSession $session): Money
    {
        return Money::of($this->cashPosted($session)
            ->where('type', MovementType::Inflow)
            ->sum('amount'), $session->currency);
    }

    public function cashOutflows(CashSession $session): Money
    {
        return Money::of($this->cashPosted($session)
            ->where('type', MovementType::Outflow)
            ->sum('amount'), $session->currency);
    }

    /**
     * @return list<array{method: string, label: string, inflows: Money, outflows: Money, net: Money}>
     */
    public function reconcileByPaymentMethod(CashSession $session): array
    {
        // R-CLO-04 : tous les moyens journalisés sur la session (espèces, MoMo, banque).
        $rows = CashMovement::query()
            ->where('cash_session_id', $session->id)
            ->where('status', MovementStatus::Posted)
            ->whereNull('reverses_id')
            ->get(['payment_method', 'type', 'amount']);

        /** @var array<string, array{method: string, label: string, inflows: int, outflows: int}> $grouped */
        $grouped = [];

        foreach (PaymentMethod::cases() as $method) {
            $grouped[$method->value] = [
                'method' => $method->value,
                'label' => $method->label(),
                'inflows' => 0,
                'outflows' => 0,
            ];
        }

        foreach ($rows as $row) {
            $key = $row->payment_method->value;
            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'method' => $key,
                    'label' => $row->payment_method->label(),
                    'inflows' => 0,
                    'outflows' => 0,
                ];
            }
            if ($row->type === MovementType::Inflow) {
                $grouped[$key]['inflows'] += $row->amount;
            } else {
                $grouped[$key]['outflows'] += $row->amount;
            }
        }

        $result = [];
        foreach ($grouped as $line) {
            if ($line['inflows'] === 0 && $line['outflows'] === 0) {
                continue;
            }
            $result[] = [
                'method' => $line['method'],
                'label' => $line['label'],
                'inflows' => Money::of($line['inflows'], $session->currency),
                'outflows' => Money::of($line['outflows'], $session->currency),
                'net' => Money::of($line['inflows'] - $line['outflows'], $session->currency),
            ];
        }

        return $result;
    }

    /**
     * Mouvements espèces postés, hors contre-passations (R-MOV-05).
     *
     * @return Collection<int, CashMovement>
     */
    private function cashPosted(CashSession $session): Collection
    {
        return CashMovement::query()
            ->where('cash_session_id', $session->id)
            ->where('payment_method', PaymentMethod::Cash)
            ->where('status', MovementStatus::Posted)
            ->whereNull('reverses_id')
            ->get(['type', 'amount']);
    }
}
