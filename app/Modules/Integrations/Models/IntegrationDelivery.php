<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Models;

use App\Modules\Core\Tenancy\BelongsToCompany;
use App\Modules\Core\Tenancy\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Tentative de livraison webhook (R-INT-03).
 *
 * @property int $id
 * @property string $uuid
 * @property int $company_id
 * @property int $integration_id
 * @property string $event
 * @property string $status
 * @property int $attempt
 * @property int|null $http_status
 * @property string|null $error
 * @property Carbon|null $delivered_at
 * @property Carbon|null $created_at
 */
class IntegrationDelivery extends Model
{
    use BelongsToCompany;
    use HasUuid;

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_SUCCEEDED = 'succeeded';

    public const string STATUS_FAILED = 'failed';

    public $timestamps = false;

    protected $fillable = [
        'integration_id', 'event', 'status', 'attempt', 'http_status', 'error', 'delivered_at', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'delivered_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Integration, $this>
     */
    public function integration(): BelongsTo
    {
        return $this->belongsTo(Integration::class);
    }
}
