<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Services;

use App\Modules\Cash\Models\CashRegister;
use App\Modules\CashMovements\Enums\MovementType;
use App\Modules\CashMovements\Models\CashMovement;

final class MovementNumberGenerator
{
    /**
     * @return array{sequence: int, number: string}
     */
    public function next(CashRegister $register, MovementType $type): array
    {
        $last = CashMovement::query()
            ->where('cash_register_id', $register->id)
            ->orderByDesc('sequence')
            ->lockForUpdate()
            ->value('sequence');

        $sequence = ((int) $last) + 1;
        $prefix = $type === MovementType::Inflow ? 'E' : 'S';

        return [
            'sequence' => $sequence,
            'number' => sprintf('%s-%s-%05d', $prefix, $register->code, $sequence),
        ];
    }
}
