<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Queries;

use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\CashMovements\Enums\MovementStatus;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Tenancy\CurrentCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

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
            'effective' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @param  array{type?: string|null, payment_method?: string|null, status?: string|null, register?: string|null, from?: string|null, to?: string|null, q?: string|null, effective?: bool|string|null}  $filters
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

        // Dates interprétées dans le fuseau de l'entreprise (R-GEN-04).
        $timezone = $this->current->getOrFail()->timezone;
        if (! empty($filters['from'])) {
            $from = Carbon::parse($filters['from'], $timezone)->startOfDay()->utc();
            $query->where('recorded_at', '>=', $from);
        }
        if (! empty($filters['to'])) {
            $to = Carbon::parse($filters['to'], $timezone)->endOfDay()->utc();
            $query->where('recorded_at', '<=', $to);
        }

        if (! empty($filters['q'])) {
            $q = '%'.$filters['q'].'%';
            $query->where(function (Builder $builder) use ($q): void {
                $builder->where('number', 'ilike', $q)
                    ->orWhere('label', 'ilike', $q);
            });
        }

        // Brouillard / totaux opérationnels : exclure contre-passations et originaux annulés.
        if (filter_var($filters['effective'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $query->where('status', MovementStatus::Posted)->whereNull('reverses_id');
        }

        return $query->orderByDesc('recorded_at')->orderByDesc('id');
    }
}
