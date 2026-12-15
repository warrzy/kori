<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Models;

use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Enums\Currency;
use App\Modules\Core\Support\Money;
use App\Modules\Core\Tenancy\BelongsToCompany;
use App\Modules\Core\Tenancy\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Transfert d'espèces entre deux caisses de la même entreprise (R-MOV-11).
 *
 * @property int $id
 * @property string $uuid
 * @property int $company_id
 * @property Currency $currency
 * @property int $amount
 * @property int $from_register_id
 * @property int $to_register_id
 * @property int|null $from_session_id
 * @property int|null $to_session_id
 * @property int $recorded_by
 * @property Carbon $recorded_at
 * @property string|null $note
 */
class CashTransfer extends Model
{
    use BelongsToCompany;
    use HasUuid;

    protected $guarded = ['id', 'uuid', 'company_id'];

    protected function casts(): array
    {
        return [
            'currency' => Currency::class,
            'amount' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<CashRegister, $this>
     */
    public function fromRegister(): BelongsTo
    {
        return $this->belongsTo(CashRegister::class, 'from_register_id');
    }

    /**
     * @return BelongsTo<CashRegister, $this>
     */
    public function toRegister(): BelongsTo
    {
        return $this->belongsTo(CashRegister::class, 'to_register_id');
    }

    /**
     * @return BelongsTo<CashSession, $this>
     */
    public function fromSession(): BelongsTo
    {
        return $this->belongsTo(CashSession::class, 'from_session_id');
    }

    /**
     * @return BelongsTo<CashSession, $this>
     */
    public function toSession(): BelongsTo
    {
        return $this->belongsTo(CashSession::class, 'to_session_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * @return HasMany<CashMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(CashMovement::class, 'transfer_id');
    }

    public function money(): Money
    {
        return Money::of($this->amount, $this->currency);
    }
}
