<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\CashMovements\Enums\MovementStatus;
use App\Modules\CashMovements\Enums\MovementType;
use App\Modules\CashMovements\Enums\PaymentMethod;
use App\Modules\CashMovements\Models\CashMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashMovement>
 */
class CashMovementFactory extends Factory
{
    protected $model = CashMovement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sequence' => 1,
            'number' => 'E-'.fake()->unique()->numerify('#####'),
            'type' => MovementType::Inflow,
            'payment_method' => PaymentMethod::Cash,
            'amount' => 10_000,
            'label' => 'Encaissement de test',
            'status' => MovementStatus::Posted,
            'recorded_at' => now(),
        ];
    }

    public function forSession(CashSession $session, User $recorder): static
    {
        return $this->state(fn () => [
            'company_id' => $session->company_id,
            'cash_register_id' => $session->cash_register_id,
            'cash_session_id' => $session->id,
            'currency' => $session->currency,
            'recorded_by' => $recorder->id,
        ]);
    }

    public function forRegister(CashRegister $register, User $recorder): static
    {
        return $this->state(fn () => [
            'company_id' => $register->company_id,
            'cash_register_id' => $register->id,
            'currency' => $register->currency,
            'recorded_by' => $recorder->id,
        ]);
    }

    public function outflow(int $amount = 5_000): static
    {
        return $this->state(fn () => [
            'type' => MovementType::Outflow,
            'number' => 'S-'.fake()->unique()->numerify('#####'),
            'amount' => $amount,
            'label' => 'Décaissement de test',
        ]);
    }
}
