<?php

declare(strict_types=1);

namespace App\Modules\Cash\Queries;

use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Tenancy\CurrentCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Requêtes de lecture partagées par le web, l'API et les tableaux de bord (R-API-01, R-CAI-05).
 */
final readonly class CashQueries
{
    public function __construct(private CurrentCompany $current) {}

    /**
     * @return Builder<CashRegister>
     */
    public function registers(User $user): Builder
    {
        $query = CashRegister::query()->orderByDesc('is_active')->orderBy('code');
        if (! $this->current->can(Permission::RegistersViewAll)) {
            $query->assignedTo($user);
        }

        return $query;
    }

    /**
     * @param  array{status?: string|null, register?: string|null, from?: string|null, to?: string|null}  $filters
     * @return Builder<CashSession>
     */
    public function sessions(User $user, array $filters = []): Builder
    {
        $query = CashSession::query()->orderByDesc('opened_at')->orderByDesc('id');

        if (! $this->current->can(Permission::RegistersViewAll)) {
            $query->whereHas('register', fn (Builder $q) => $q->whereHas('cashiers', fn (Builder $c) => $c->whereKey($user->id)));
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['register'])) {
            $query->whereHas('register', fn (Builder $q) => $q->where('uuid', $filters['register']));
        }
        if (! empty($filters['from'])) {
            $query->where('opened_at', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->where('opened_at', '<', Carbon::parse($filters['to'])->addDay());
        }

        return $query;
    }

    /**
     * Règles de validation communes des filtres de sessions.
     *
     * @return array<string, list<string>>
     */
    public static function sessionFilterRules(): array
    {
        return [
            'status' => ['nullable', 'string', 'in:open,closed,validated'],
            'register' => ['nullable', 'uuid'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}
