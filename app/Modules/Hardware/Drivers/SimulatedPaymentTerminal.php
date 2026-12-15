<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Drivers;

use App\Modules\Core\Support\Money;
use App\Modules\Hardware\Contracts\PaymentTerminalInterface;
use App\Modules\Hardware\Enums\PaymentStatus;
use App\Modules\Hardware\Services\HardwareSimulator;
use LogicException;

/**
 * Terminal de paiement simulé (carte, Mobile Money, QR). Interdit en production.
 * Idempotent : une même clé renvoie la même référence.
 */
final readonly class SimulatedPaymentTerminal implements PaymentTerminalInterface
{
    public function __construct(private HardwareSimulator $simulator)
    {
        if (app()->isProduction()) {
            throw new LogicException('Le terminal de paiement simulé est interdit en production.');
        }
    }

    public function request(Money $amount, string $idempotencyKey): string
    {
        $state = $this->simulator->state();
        /** @var array<string, array<string, mixed>> $payments */
        $payments = (array) $state['payments'];
        foreach ($payments as $ref => $p) {
            if (($p['key'] ?? null) === $idempotencyKey) {
                return (string) $ref;
            }
        }

        $reference = 'SIM-'.strtoupper(bin2hex(random_bytes(5)));
        $status = match ($state['payment_scenario']) {
            'decline' => PaymentStatus::Declined,
            'pending' => PaymentStatus::Pending,
            'expire' => PaymentStatus::Expired,
            default => PaymentStatus::Confirmed,
        };
        $payments[$reference] = ['key' => $idempotencyKey, 'amount' => $amount->amount, 'currency' => $amount->currency->value, 'status' => $status->value];
        $this->simulator->update(['payments' => array_slice($payments, -20, null, true)]);

        return $reference;
    }

    public function status(string $reference): PaymentStatus
    {
        $payment = ((array) $this->simulator->state()['payments'])[$reference] ?? null;

        return is_array($payment) ? PaymentStatus::from((string) $payment['status']) : PaymentStatus::Expired;
    }

    public function cancel(string $reference): PaymentStatus
    {
        $payments = (array) $this->simulator->state()['payments'];
        if (isset($payments[$reference]) && is_array($payments[$reference]) && $payments[$reference]['status'] === PaymentStatus::Pending->value) {
            $payments[$reference]['status'] = PaymentStatus::Cancelled->value;
            $this->simulator->update(['payments' => $payments]);
        }

        return $this->status($reference);
    }

    public function isSimulated(): bool
    {
        return true;
    }
}
