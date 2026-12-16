<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\CashMovements\Enums\CategoryDirection;
use App\Modules\CashMovements\Models\MovementCategory;
use App\Modules\Tenancy\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MovementCategory>
 */
class MovementCategoryFactory extends Factory
{
    protected $model = MovementCategory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('CAT-##')),
            'name' => fake()->words(2, true),
            'direction' => CategoryDirection::Both,
            'is_active' => true,
        ];
    }

    public function forCompany(Company $company): static
    {
        return $this->state(fn () => ['company_id' => $company->id]);
    }
}
