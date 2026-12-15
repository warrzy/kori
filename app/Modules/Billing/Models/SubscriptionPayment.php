<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use App\Modules\Core\Enums\Currency;
use App\Modules\Core\Tenancy\BelongsToCompany;
use App\Modules\Core\Tenancy\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Paiement d'un abonnement KORI (R-ABO-07) : totalement séparé des caisses des clients.
 *
 * @property int $id
 * @property string $uuid
 * @property int $subscription_id
 * @property int $company_id
 * @property int $amount
 * @property Currency $currency
 * @property string $status
 * @property string|null $provider
 * @property string|null $provider_reference
 * @property Carbon|null $paid_at
 * @property Carbon $created_at
 */
class SubscriptionPayment extends Model
{
    use BelongsToCompany;
    use HasUuid;

    protected $fillable = ['subscription_id', 'amount', 'currency', 'status', 'provider', 'provider_reference', 'paid_at'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'currency' => Currency::class, 'paid_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Subscription, $this>
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}
