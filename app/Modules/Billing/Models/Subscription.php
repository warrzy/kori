<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use App\Modules\Billing\Enums\BillingCycle;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Core\Tenancy\BelongsToCompany;
use App\Modules\Core\Tenancy\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Abonnement d'une entreprise à une offre KORI.
 * Le Super Admin y accède via withoutGlobalScopes() (administration de la plateforme).
 *
 * @property int $id
 * @property string $uuid
 * @property int $company_id
 * @property int $plan_id
 * @property SubscriptionStatus $status
 * @property BillingCycle $billing_cycle
 * @property Carbon|null $trial_ends_at
 * @property Carbon|null $current_period_starts_at
 * @property Carbon|null $current_period_ends_at
 * @property bool $auto_renew
 * @property Carbon|null $suspended_at
 * @property Carbon|null $cancelled_at
 * @property Carbon|null $expired_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Plan $plan
 */
class Subscription extends Model
{
    use BelongsToCompany;
    use HasUuid;

    protected $fillable = [
        'plan_id', 'status', 'billing_cycle', 'trial_ends_at', 'current_period_starts_at',
        'current_period_ends_at', 'auto_renew', 'suspended_at', 'cancelled_at', 'expired_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'billing_cycle' => BillingCycle::class,
            'trial_ends_at' => 'datetime',
            'current_period_starts_at' => 'datetime',
            'current_period_ends_at' => 'datetime',
            'auto_renew' => 'boolean',
            'suspended_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'expired_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return HasMany<SubscriptionPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    /**
     * @param  Builder<Subscription>  $query
     */
    public function scopeCurrent(Builder $query): void
    {
        $query->whereIn('status', SubscriptionStatus::currentValues());
    }

    public function endsAt(): ?Carbon
    {
        return $this->status === SubscriptionStatus::Trialing ? $this->trial_ends_at : $this->current_period_ends_at;
    }

    /**
     * @return array<string, mixed>
     */
    public function toPresentation(): array
    {
        return [
            'uuid' => $this->uuid,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'billing_cycle' => $this->billing_cycle->value,
            'billing_cycle_label' => $this->billing_cycle->label(),
            'trial_ends_at' => $this->trial_ends_at?->toIso8601String(),
            'current_period_ends_at' => $this->current_period_ends_at?->toIso8601String(),
            'ends_at' => $this->endsAt()?->toIso8601String(),
            'auto_renew' => $this->auto_renew,
            'plan' => $this->relationLoaded('plan') ? ['uuid' => $this->plan->uuid, 'code' => $this->plan->code, 'name' => $this->plan->name] : null,
        ];
    }
}
