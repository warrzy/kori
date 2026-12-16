<?php

declare(strict_types=1);

namespace App\Modules\Core\Contracts;

use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Support\Money;

/**
 * Détail entrées / sorties espèces pour la clôture (R-CLO-01).
 * Étend le flux net (R-SES-04) sans forcer tous les modules à le fournir.
 */
interface DetailedCashFlowProvider extends CashBalanceProvider
{
    /** Total des encaissements espèces de la session (positif). */
    public function cashInflows(CashSession $session): Money;

    /** Total des décaissements espèces de la session (positif). */
    public function cashOutflows(CashSession $session): Money;
}
