<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Models;

use App\Modules\Core\Tenancy\BelongsToCompany;
use App\Modules\Core\Tenancy\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Endpoint webhook d'une entreprise (R-INT-01).
 *
 * @property int $id
 * @property string $uuid
 * @property int $company_id
 * @property string $name
 * @property string $callback_url
 * @property string $secret
 * @property list<string> $events
 * @property bool $is_active
 * @property Carbon|null $last_delivery_at
 */
class Integration extends Model
{
    use BelongsToCompany;
    use HasUuid;

    protected $fillable = ['name', 'callback_url', 'secret', 'events', 'is_active', 'last_delivery_at'];

    protected $hidden = ['secret'];

    protected function casts(): array
    {
        return [
            'events' => 'array',
            'is_active' => 'boolean',
            'last_delivery_at' => 'datetime',
            'secret' => 'encrypted',
        ];
    }

    /**
     * @return HasMany<IntegrationDelivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(IntegrationDelivery::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function toPresentation(): array
    {
        return [
            'uuid' => $this->uuid,
            'name' => $this->name,
            'callback_url' => $this->callback_url,
            'events' => $this->events,
            'is_active' => $this->is_active,
            'last_delivery_at' => $this->last_delivery_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
