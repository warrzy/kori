<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Cash\Models\CashRegister;
use App\Modules\Core\Enums\Currency;
use App\Modules\Tenancy\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashRegister>
 */
class CashRegisterFactory extends Factory
{
    protected $model = CashRegister::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'code' => 'CAISSE-'.fake()->unique()->numerify('###'),
            'name' => 'Caisse '.fake()->word(),
            'account_code' => CashRegister::DEFAULT_ACCOUNT,
            'currency' => Currency::XOF,
            'is_active' => true,
        ];
    }

    public function forCompany(Company $company): static
    {
        return $this->state(fn () => ['company_id' => $company->id, 'currency' => $company->currency]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
