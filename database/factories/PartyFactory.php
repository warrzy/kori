<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\CashMovements\Enums\PartyType;
use App\Modules\CashMovements\Models\Party;
use App\Modules\Tenancy\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Party>
 */
class PartyFactory extends Factory
{
    protected $model = Party::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => PartyType::Other,
            'name' => fake()->company(),
            'reference' => null,
            'phone' => null,
            'email' => null,
            'is_active' => true,
        ];
    }

    public function forCompany(Company $company): static
    {
        return $this->state(fn () => ['company_id' => $company->id]);
    }
}
