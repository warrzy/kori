<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashSession>
 */
class CashSessionFactory extends Factory
{
    protected $model = CashSession::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sequence' => 1,
            'status' => CashSessionStatus::Open,
            'opened_at' => now(),
            'opening_amount' => 50_000,
            'opening_difference' => 0,
        ];
    }

    public function forRegister(CashRegister $register, User $opener): static
    {
        return $this->state(fn () => [
            'company_id' => $register->company_id,
            'cash_register_id' => $register->id,
            'currency' => $register->currency,
            'opened_by' => $opener->id,
        ]);
    }

    public function closed(User $closer, int $counted = 50_000, int $expected = 50_000): static
    {
        return $this->state(fn () => [
            'status' => CashSessionStatus::Closed,
            'closed_by' => $closer->id,
            'closed_at' => now(),
            'closing_expected_amount' => $expected,
            'closing_counted_amount' => $counted,
            'closing_difference' => $counted - $expected,
            'closing_note' => $counted === $expected ? null : 'Écart constaté au comptage',
        ]);
    }
}
