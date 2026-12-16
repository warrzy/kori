<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Models;

use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\CashMovements\Enums\MovementStatus;
use App\Modules\CashMovements\Enums\MovementType;
use App\Modules\CashMovements\Enums\PaymentMethod;
use App\Modules\Core\Enums\Currency;
use App\Modules\Core\Support\Money;
use App\Modules\Core\Tenancy\BelongsToCompany;
use App\Modules\Core\Tenancy\HasUuid;
use Database\Factories\CashMovementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Mouvement de caisse (encaissement / décaissement) — LOT 02.
 *
 * @property int $id
 * @property string $uuid
 * @property int $company_id
 * @property int $cash_register_id
 * @property int|null $cash_session_id
 * @property int $sequence
 * @property string $number
 * @property MovementType $type
 * @property PaymentMethod $payment_method
 * @property Currency $currency
 * @property int $amount
 * @property string $label
 * @property string|null $note
 * @property MovementStatus $status
 * @property int|null $category_id
 * @property int|null $party_id
 * @property int|null $transfer_id
 * @property int|null $reverses_id
 * @property int|null $reversed_by_id
 * @property int $recorded_by
 * @property Carbon $recorded_at
 * @property string|null $client_reference
 * @property-read CashRegister $register
 * @property-read CashSession|null $session
 * @property-read MovementCategory|null $category
 * @property-read Party|null $party
 * @property-read User $recorder
 */
class CashMovement extends Model
{
    use BelongsToCompany;

    /** @use HasFactory<CashMovementFactory> */
    use HasFactory;

    use HasUuid;

    protected $guarded = ['id', 'uuid', 'company_id'];

    protected function casts(): array
    {
        return [
            'type' => MovementType::class,
            'payment_method' => PaymentMethod::class,
            'status' => MovementStatus::class,
            'currency' => Currency::class,
            'amount' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }

    protected static function newFactory(): CashMovementFactory
    {
        return CashMovementFactory::new();
    }

    protected static function booted(): void
    {
        // Un mouvement contre-passé reste immuable (annulation = nouvelle écriture).
        static::updating(function (CashMovement $movement): void {
            if ($movement->getOriginal('status') === MovementStatus::Reversed->value
                || $movement->getOriginal('status') === MovementStatus::Reversed) {
                $dirty = array_diff(array_keys($movement->getDirty()), ['updated_at']);
                if ($dirty !== [] && $dirty !== ['reversed_by_id'] && ! (count($dirty) === 1 && in_array('reversed_by_id', $dirty, true))) {
                    // Autoriser uniquement le lien reversed_by_id lors de la contre-passation.
                    $allowed = ['status', 'reversed_by_id', 'updated_at'];
                    foreach ($dirty as $field) {
                        if (! in_array($field, $allowed, true)) {
                            throw new LogicException('Un mouvement contre-passé ne peut plus être modifié.');
                        }
                    }
                }
            }
        });

        static::deleting(function (): void {
            throw new LogicException('Un mouvement de caisse ne peut pas être supprimé (contre-passation uniquement).');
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
     * @return BelongsTo<CashSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(CashSession::class, 'cash_session_id');
    }

    /**
     * @return BelongsTo<MovementCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(MovementCategory::class, 'category_id');
    }

    /**
     * @return BelongsTo<Party, $this>
     */
    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'party_id');
    }

    /**
     * @return BelongsTo<CashTransfer, $this>
     */
    public function transfer(): BelongsTo
    {
        return $this->belongsTo(CashTransfer::class, 'transfer_id');
    }

    /**
     * @return BelongsTo<CashMovement, $this>
     */
    public function reverses(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_id');
    }

    /**
     * @return BelongsTo<CashMovement, $this>
     */
    public function reversedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversed_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * @return HasMany<CashMovementAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(CashMovementAttachment::class, 'cash_movement_id');
    }

    public function money(): Money
    {
        return Money::of($this->amount, $this->currency);
    }

    public function isPosted(): bool
    {
        return $this->status === MovementStatus::Posted;
    }

    public function signedAmount(): int
    {
        return $this->type === MovementType::Inflow ? $this->amount : -$this->amount;
    }
}
