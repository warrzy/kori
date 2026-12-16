<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Modules\Core\Enums\Currency;
use App\Modules\Expenses\Enums\ExpenseRequestStatus;
use App\Modules\Expenses\Models\ExpenseRequest;
use App\Modules\Tenancy\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExpenseRequest>
 */
class ExpenseRequestFactory extends Factory
{
    protected $model = ExpenseRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => 'DEP-'.fake()->unique()->numerify('#####'),
            'status' => ExpenseRequestStatus::Draft,
            'amount' => fake()->numberBetween(1_000, 50_000),
            'currency' => Currency::XOF,
            'label' => fake()->sentence(3),
            'description' => fake()->optional()->sentence(),
        ];
    }

    public function forCompany(Company $company, User $requester): static
    {
        return $this->state(fn () => [
            'company_id' => $company->id,
            'currency' => $company->currency,
            'requested_by' => $requester->id,
        ]);
    }

    public function submitted(): static
    {
        return $this->state(fn () => [
            'status' => ExpenseRequestStatus::Submitted,
            'submitted_at' => now(),
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => ExpenseRequestStatus::Approved,
            'submitted_at' => now()->subHour(),
            'first_approved_at' => now(),
        ]);
    }
}
