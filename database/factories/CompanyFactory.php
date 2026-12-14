<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Modules\Core\Authorization\Role;
use App\Modules\Core\Enums\OhadaCountry;
use App\Modules\Tenancy\Models\Company;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    protected $model = Company::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $country = OhadaCountry::CI;

        return [
            'name' => fake()->company(),
            'country' => $country,
            'currency' => $country->defaultCurrency(),
            'timezone' => $country->timezone(),
            'city' => fake()->city(),
        ];
    }

    public function inCountry(OhadaCountry $country): static
    {
        return $this->state(fn () => [
            'country' => $country,
            'currency' => $country->defaultCurrency(),
            'timezone' => $country->timezone(),
        ]);
    }

    /**
     * Rattache un utilisateur (créé si absent) avec le rôle donné.
     */
    public static function addMember(Company $company, Role $role, ?User $user = null, bool $active = true): User
    {
        $user ??= User::factory()->create(['current_company_id' => $company->id]);
        if ($user->current_company_id === null) {
            $user->forceFill(['current_company_id' => $company->id])->save();
        }

        Membership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'role' => $role,
            'is_active' => $active,
        ]);

        return $user;
    }
}
