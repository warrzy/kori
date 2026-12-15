<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Models\User;
use App\Modules\Billing\Services\SubscriptionManager;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Authorization\Role;
use App\Modules\Core\Enums\OhadaCountry;
use App\Modules\Tenancy\Events\CompanyRegistered;
use App\Modules\Tenancy\Models\Company;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Support\Facades\DB;

/**
 * R-ENT-03, R-ENT-05 : l'inscription crée l'utilisateur, son entreprise, et l'en rend propriétaire.
 */
final readonly class CreateCompanyWithOwner
{
    public function __construct(
        private AuditLogger $audit,
        private SubscriptionManager $subscriptions,
    ) {}

    /**
     * @param  array{name: string, email: string, password: string, company_name: string, country: string}  $data
     */
    public function handle(array $data): User
    {
        $user = DB::transaction(function () use ($data): User {
            $country = OhadaCountry::from($data['country']);

            $company = Company::create([
                'name' => $data['company_name'],
                'country' => $country,
                'currency' => $country->defaultCurrency(),
                'timezone' => $country->timezone(),
            ]);

            $user = User::create([
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'password' => $data['password'],
                'current_company_id' => $company->id,
            ]);

            Membership::create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'role' => Role::Owner,
                'is_active' => true,
            ]);

            $this->audit->log('company.registered', $company, ['country' => $country->value], $company, $user);

            // R-ABO-02 : période d'essai sur l'offre par défaut.
            $this->subscriptions->startTrial($company);

            return $user;
        });

        /** @var Company $company */
        $company = Company::query()->findOrFail($user->current_company_id);
        CompanyRegistered::dispatch($company, $user);

        return $user;
    }
}
