<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Services;

use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Cash\Services\CashBalanceCalculator;
use App\Modules\CashMovements\Enums\MovementType;
use App\Modules\CashMovements\Enums\PaymentMethod;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use App\Modules\Core\Support\Money;

/**
 * Contrôle solde négatif et plafonds espèces (R-MOV-04, R-MOV-10).
 */
final readonly class CashSessionBalanceGuard
{
    public function __construct(private CashBalanceCalculator $calculator) {}

    public function assertAllowed(
        CashSession $session,
        CashRegister $register,
        MovementType $type,
        PaymentMethod $method,
        Money $amount,
    ): void {
        if (! $method->affectsCashSessionBalance()) {
            return;
        }

        $expected = $this->calculator->expected($session);
        $next = $type === MovementType::Inflow
            ? $expected->plus($amount)
            : $expected->minus($amount);

        $this->assertBounds($register, $next);
    }

    /**
     * Après contre-passation, le mouvement original est exclu du solde (ainsi que l'écriture inverse).
     * On simule donc le solde en retirant la contribution de l'original (R-MOV-04, R-MOV-10).
     */
    public function assertReversalAllowed(CashSession $session, CashRegister $register, CashMovement $original): void
    {
        if (! $original->payment_method->affectsCashSessionBalance()) {
            return;
        }

        $expected = $this->calculator->expected($session);
        $amount = Money::of($original->amount, $original->currency);
        // Retirer un encaissement diminue le solde ; retirer un décaissement l'augmente.
        $after = $original->type === MovementType::Inflow
            ? $expected->minus($amount)
            : $expected->plus($amount);

        $this->assertBounds($register, $after);
    }

    public function alertTriggered(CashSession $session, CashRegister $register): bool
    {
        if ($register->cash_alert_threshold === null) {
            return false;
        }

        $expected = $this->calculator->expected($session);

        return $expected->amount >= $register->cash_alert_threshold;
    }

    private function assertBounds(CashRegister $register, Money $next): void
    {
        // R-MOV-04 — interdiction du solde espèces négatif.
        if ($next->isNegative()) {
            throw BusinessRuleViolation::of(
                'R-MOV-04',
                'amount',
                'Le solde espèces de la session serait négatif ('.$next->format().').',
            );
        }

        // R-MOV-10 — plafond de caisse.
        if ($register->cash_ceiling !== null && $next->amount > $register->cash_ceiling) {
            throw BusinessRuleViolation::of(
                'R-MOV-10',
                'amount',
                'Le plafond de caisse ('.Money::of($register->cash_ceiling, $register->currency)->format().') serait dépassé.',
            );
        }
    }
}
