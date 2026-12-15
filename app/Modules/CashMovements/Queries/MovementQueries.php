<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Queries;

use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Tenancy\CurrentCompany;
use Illuminate\Database\Eloquent\Builder;

final readonly class MovementQueries
{
    public function __construct(private CurrentCompany $current) {}

    /**
     * @return array<string, mixed>
     */
    public static function filterRules(): array
    {
        return [
            'type' => ['nullable', 'in:inflow,outflow'],
            'payment_method' => ['nullable', 'in:cash,mobile_money,bank'],
            'status' => ['nullable', 'in:posted,reversed'],
            'register' => ['nullable', 'uuid'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @param  array{type?: string|null, payment_method?: string|null, status?: string|null, register?: string|null, from?: string|null, to?: string|null, q?: string|null}  $filters
     * @return Builder<CashMovement>
     */
    public function movements(User $user, array $filters = []): Builder
    {
        $query = CashMovement::query()->with(['register', 'session.register', 'category', 'party', 'recorder', 'attachments']);

        if (! $this->current->can(Permission::MovementsOperateAll) && ! $this->current->can(Permission::RegistersViewAll)) {
            $assigned = CashRegister::query()->assignedTo($user)->pluck('id');
            $query->whereIn('cash_register_id', $assigned);
        }

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }
        if (! empty($filters['payment_method'])) {
            $query->where('payment_method', $filters['payment_method']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['register'])) {
            $query->whereHas('register', fn (Builder $q) => $q->where('uuid', $filters['register']));
        }
        if (! empty($filters['from'])) {
            $query->whereDate('recorded_at', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate('recorded_at', '<=', $filters['to']);
        }
        if (! empty($filters['q'])) {
            $q = '%'.$filters['q'].'%';
            $query->where(function (Builder $builder) use ($q): void {
                $builder->where('number', 'ilike', $q)
                    ->orWhere('label', 'ilike', $q);
            });
        }

        return $query->orderByDesc('recorded_at')->orderByDesc('id');
    }
}
