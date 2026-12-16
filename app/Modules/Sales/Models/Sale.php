<?php

declare(strict_types=1);

namespace App\Modules\Sales\Models;

use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\CashMovements\Models\Party;
use App\Modules\Core\Enums\Currency;
use App\Modules\Core\Support\Money;
use App\Modules\Core\Tenancy\BelongsToCompany;
use App\Modules\Core\Tenancy\HasUuid;
use App\Modules\Sales\Enums\SalePaymentMethod;
use App\Modules\Sales\Enums\SaleStatus;
use Database\Factories\SaleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Vente / ticket de caisse (LOT 04 ventes).
 *
 * @property int $id
 * @property string $uuid
 * @property int $company_id
 * @property string|null $number
 * @property SaleStatus $status
 * @property Currency $currency
 * @property int $subtotal_amount
 * @property int $tax_amount
 * @property int $total_amount
 * @property int|null $party_id
 * @property string|null $customer_label
 * @property string|null $note
 * @property int $created_by
 * @property int|null $finalized_by
 * @property Carbon|null $finalized_at
 * @property int|null $cash_register_id
 * @property int|null $cash_movement_id
 * @property SalePaymentMethod|null $payment_method
 */
class Sale extends Model
{
    use BelongsToCompany;

    /** @use HasFactory<SaleFactory> */
    use HasFactory;

    use HasUuid;

    protected $guarded = ['id', 'uuid', 'company_id'];

    protected function casts(): array
    {
        return [
            'status' => SaleStatus::class,
            'currency' => Currency::class,
            'payment_method' => SalePaymentMethod::class,
            'subtotal_amount' => 'integer',
            'tax_amount' => 'integer',
            'total_amount' => 'integer',
            'finalized_at' => 'datetime',
        ];
    }

    protected static function newFactory(): SaleFactory
    {
        return SaleFactory::new();
    }

    public function total(): Money
    {
        return Money::of($this->total_amount, $this->currency);
    }

    /** @return HasMany<SaleLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(SaleLine::class)->orderBy('position');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<Party, $this> */
    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    /** @return BelongsTo<CashRegister, $this> */
    public function register(): BelongsTo
    {
        return $this->belongsTo(CashRegister::class, 'cash_register_id');
    }

    /** @return BelongsTo<CashMovement, $this> */
    public function movement(): BelongsTo
    {
        return $this->belongsTo(CashMovement::class, 'cash_movement_id');
    }
}
