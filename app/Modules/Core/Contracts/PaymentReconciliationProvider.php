<?php

declare(strict_types=1);

namespace App\Modules\Core\Contracts;

use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Support\Money;

/**
 * Rapprochement des flux par moyen de paiement pour les rapports X/Z (R-CLO-04).
 */
interface PaymentReconciliationProvider
{
    /**
     * @return list<array{method: string, label: string, inflows: Money, outflows: Money, net: Money}>
     */
    public function reconcileByPaymentMethod(CashSession $session): array;
}
