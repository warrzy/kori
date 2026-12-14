<?php

declare(strict_types=1);

namespace App\Modules\Cash\Models;

use App\Models\User;
use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Core\Enums\Currency;
use App\Modules\Core\Support\Money;
use App\Modules\Core\Tenancy\BelongsToCompany;
use App\Modules\Core\Tenancy\HasUuid;
use Database\Factories\CashSessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Session de caisse : période entre l'ouverture et la clôture d'une caisse.
 *
 * @property int $id
 * @property string $uuid
 * @property int $company_id
 * @property int $cash_register_id
 * @property int $sequence
 * @property CashSessionStatus $status
 * @property Currency $currency
 * @property string|null $client_reference
 * @property int $opened_by
 * @property Carbon $opened_at
 * @property int $opening_amount
 * @property array<string, int>|null $opening_denominations
 * @property int|null $opening_reference_amount
 * @property int $opening_difference
 * @property string|null $opening_note
 * @property int|null $closed_by
 * @property Carbon|null $closed_at
 * @property int|null $closing_expected_amount
 * @property int|null $closing_counted_amount
 * @property array<string, int>|null $closing_denominations
 * @property int|null $closing_difference
 * @property string|null $closing_note
 * @property int|null $validated_by
 * @property Carbon|null $validated_at
 * @property string|null $validation_note
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read CashRegister $register
 * @property-read User $opener
 * @property-read User|null $closer
 * @property-read User|null $validator
 */
class CashSession extends Model
{
    use BelongsToCompany;

    /** @use HasFactory<CashSessionFactory> */
    use HasFactory;

    use HasUuid;

    protected $guarded = ['id', 'uuid', 'company_id'];

    protected function casts(): array
    {
        return [
            'status' => CashSessionStatus::class,
            'currency' => Currency::class,
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'validated_at' => 'datetime',
            'opening_amount' => 'integer',
            'opening_reference_amount' => 'integer',
            'opening_difference' => 'integer',
            'closing_expected_amount' => 'integer',
            'closing_counted_amount' => 'integer',
            'closing_difference' => 'integer',
            'opening_denominations' => 'array',
            'closing_denominations' => 'array',
        ];
    }

    protected static function newFactory(): CashSessionFactory
    {
        return CashSessionFactory::new();
    }

    protected static function booted(): void
    {
        // R-SES-08 : une session validée est immuable.
        static::updating(function (CashSession $session): void {
            if ($session->getOriginal('status') === CashSessionStatus::Validated) {
                throw new LogicException('Une session validée ne peut plus être modifiée.');
            }
        });
        static::deleting(function (CashSession $session): void {
            throw new LogicException('Une session de caisse ne peut pas être supprimée.');
        });
    }

    /**
     * @return BelongsTo<CashRegister, $this>
     */
    public function register(): BelongsTo
    {
        return $this->belongsTo(CashRegister::class, 'cash_register_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function isOpen(): bool
    {
        return $this->status === CashSessionStatus::Open;
    }

    public function isClosed(): bool
    {
        return $this->status === CashSessionStatus::Closed;
    }

    public function money(?int $amount): ?Money
    {
        return $amount === null ? null : Money::of($amount, $this->currency);
    }

    public function reference(): string
    {
        return sprintf('%s-%05d', $this->register->code, $this->sequence);
    }
}
