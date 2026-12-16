<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Notifications;

use App\Modules\Billing\Models\SubscriptionPayment;
use App\Modules\Core\Support\Money;
use App\Modules\Tenancy\Models\Company;

/** Justificatif / enregistrement de paiement manuel (R-ABO-07 : hors PSP). */
final class PaymentProofNotification extends KoriNotification
{
    public function __construct(
        private readonly Company $company,
        private readonly SubscriptionPayment $payment,
        private readonly bool $forAdmin = false,
    ) {}

    public function type(): string
    {
        return $this->forAdmin ? 'billing.payment_proof' : 'billing.payment_confirmed';
    }

    public function companyId(): ?int
    {
        return $this->forAdmin ? null : $this->company->id;
    }

    protected function subject(): string
    {
        return $this->forAdmin
            ? 'Justificatif de paiement — '.$this->company->name
            : 'Paiement enregistré — KORI CAISSE';
    }

    protected function content(object $notifiable): array
    {
        $amount = Money::of((int) $this->payment->amount, $this->payment->currency)->format();

        return [
            'title' => $this->forAdmin ? 'Justificatif reçu' : 'Confirmation de paiement',
            'intro' => [
                $this->forAdmin
                    ? 'Un justificatif de paiement a été enregistré pour une entreprise.'
                    : 'Nous avons enregistré votre paiement. Merci.',
            ],
            'rows' => [
                'Entreprise' => $this->company->name,
                'Montant' => $amount,
                'Statut' => (string) $this->payment->status,
                'Référence' => $this->payment->uuid,
            ],
            'tone' => 'success',
        ];
    }

    protected function dedupBase(): string
    {
        return 'payment-proof:'.$this->payment->id.':'.($this->forAdmin ? 'a' : 'c');
    }
}
