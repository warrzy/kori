<?php

declare(strict_types=1);

namespace App\Modules\Core\Contracts;

use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Support\Money;

/**
 * Point d'extension du solde théorique d'une session (R-SES-04).
 *
 * Chaque module qui fait entrer ou sortir des espèces d'une caisse
 * (mouvements LOT 02, ventes LOT 04, Mobile Money LOT 07, versements LOT 08)
 * enregistre une implémentation taguée « kori.cash_balance_providers ».
 * Le module Cash n'a ainsi jamais besoin de connaître ces modules.
 */
interface CashBalanceProvider
{
    /** Identifiant stable de la contribution (ex. « movements »). */
    public function key(): string;

    /** Libellé français affiché dans le détail du solde théorique. */
    public function label(): string;

    /** Flux net (entrées − sorties) de la session, signé. */
    public function netFlow(CashSession $session): Money;
}
