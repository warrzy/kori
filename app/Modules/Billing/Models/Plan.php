<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use App\Modules\Billing\Enums\PlanFeature;
use App\Modules\Billing\Enums\PlanLimit;
use App\Modules\Core\Enums\Currency;
use App\Modules\Core\Support\Money;
use App\Modules\Core\Tenancy\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Offre commerciale KORI (donnée plateforme, non rattachée à une entreprise).
 *
 * @property int $id
 * @property string $uuid
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property Currency $currency
 * @property int|null $monthly_price
 * @property int|null $yearly_price
 * @property int $trial_days
 * @property array<string, int|null> $limits
 * @property array<string, bool> $features
 * @property array<int, string>|null $modules
 * @property bool $is_active
 * @property bool $is_public
 * @property int $sort_order
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Plan extends Model
{
    use HasUuid;

    protected $fillable = [
        'code', 'name', 'description', 'currency', 'monthly_price', 'yearly_price', 'trial_days',
        'limits', 'features', 'modules', 'is_active', 'is_public', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'currency' => Currency::class,
            'monthly_price' => 'integer',
            'yearly_price' => 'integer',
            'trial_days' => 'integer',
            'limits' => 'array',
            'features' => 'array',
            'modules' => 'array',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function limit(PlanLimit $limit): ?int
    {
        $value = $this->limits[$limit->value] ?? null;

        return $value === null ? null : (int) $value;
    }

    public function hasFeature(PlanFeature $feature): bool
    {
        return (bool) ($this->features[$feature->value] ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function toPresentation(): array
    {
        $price = fn (?int $amount) => $amount === null ? null : Money::of($amount, $this->currency);

        return [
            'uuid' => $this->uuid,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'currency' => $this->currency->value,
            'monthly_price' => $price($this->monthly_price),
            'yearly_price' => $price($this->yearly_price),
            'trial_days' => $this->trial_days,
            'limits' => array_combine(
                array_map(fn (PlanLimit $l) => $l->value, PlanLimit::cases()),
                array_map(fn (PlanLimit $l) => $this->limit($l), PlanLimit::cases()),
            ),
            'features' => array_combine(
                array_map(fn (PlanFeature $f) => $f->value, PlanFeature::cases()),
                array_map(fn (PlanFeature $f) => $this->hasFeature($f), PlanFeature::cases()),
            ),
            'is_active' => $this->is_active,
            'is_public' => $this->is_public,
            'sort_order' => $this->sort_order,
        ];
    }
}
