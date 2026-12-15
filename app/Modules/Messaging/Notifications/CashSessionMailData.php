<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Notifications;

use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Support\Money;

/**
 * Données communes aux notifications de caisse (montants formatés, jamais de justificatif).
 */
final class CashSessionMailData
{
    /**
     * @return array<string, string>
     */
    public static function rows(CashSession $session, bool $closing = false): array
    {
        $rows = [
            'Caisse' => $session->register->code.' — '.$session->register->name,
            'Session' => $session->reference(),
            'Ouverte le' => $session->opened_at->timezone(self::tz($session))->format('d/m/Y H:i'),
            'Fonds d\'ouverture' => Money::of($session->opening_amount, $session->currency)->format(),
        ];
        if ($closing && $session->closed_at !== null) {
            $rows['Clôturée le'] = $session->closed_at->timezone(self::tz($session))->format('d/m/Y H:i');
            $rows['Solde théorique'] = Money::of((int) $session->closing_expected_amount, $session->currency)->format();
            $rows['Montant compté'] = Money::of((int) $session->closing_counted_amount, $session->currency)->format();
            $rows['Écart'] = Money::of((int) $session->closing_difference, $session->currency)->format();
        }

        return $rows;
    }

    public static function url(CashSession $session): string
    {
        return route('cash.sessions.show', $session->uuid);
    }

    private static function tz(CashSession $session): string
    {
        return $session->company->timezone ?? 'Africa/Abidjan';
    }
}
