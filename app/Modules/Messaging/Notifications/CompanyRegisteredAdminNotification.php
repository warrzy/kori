<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Notifications;

use App\Models\User;
use App\Modules\Tenancy\Models\Company;

/**
 * Alerte l'équipe plateforme lors d'une inscription entreprise (R-MSG-08).
 */
final class CompanyRegisteredAdminNotification extends KoriNotification
{
    public function __construct(
        private readonly Company $company,
        private readonly User $owner,
    ) {}

    public function type(): string
    {
        return 'platform.company_registered';
    }

    protected function subject(): string
    {
        return 'Nouvelle inscription — '.$this->company->name;
    }

    protected function content(object $notifiable): array
    {
        return [
            'title' => 'Nouvelle entreprise inscrite',
            'intro' => [
                'Une entreprise vient de s\'inscrire sur KORI CAISSE.',
            ],
            'rows' => [
                'Entreprise' => $this->company->name,
                'Pays' => $this->countryLabel(),
                'Propriétaire' => $this->owner->name,
                'E-mail' => $this->owner->email,
            ],
            'tone' => 'info',
        ];
    }

    protected function dedupBase(): string
    {
        return 'company-registered:'.$this->company->id;
    }

    private function countryLabel(): string
    {
        $country = $this->company->country;
        if ($country instanceof \BackedEnum) {
            return (string) $country->value;
        }

        return is_string($country) && $country !== '' ? $country : '—';
    }
}
