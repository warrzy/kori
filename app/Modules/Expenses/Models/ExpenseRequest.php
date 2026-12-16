<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Models;

use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\Core\Enums\Currency;
use App\Modules\Core\Support\Money;
use App\Modules\Core\Tenancy\BelongsToCompany;
use App\Modules\Core\Tenancy\HasUuid;
use App\Modules\Expenses\Enums\ExpenseRequestStatus;
use Database\Factories\ExpenseRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Demande de dépense avec workflow de validation (LOT 04).
 *
 * @property int $id
 * @property string $uuid
 * @property int $company_id
 * @property string $reference
 * @property ExpenseRequestStatus $status
 * @property int $amount
 * @property Currency $currency
 * @property string $label
 * @property string|null $description
 * @property int $requested_by
 * @property Carbon|null $submitted_at
 * @property int|null $first_approved_by
 * @property Carbon|null $first_approved_at
 * @property int|null $second_approved_by
 * @property Carbon|null $second_approved_at
 * @property int|null $rejected_by
 * @property Carbon|null $rejected_at
 * @property string|null $rejection_reason
 * @property int|null $cash_register_id
 * @property int|null $cash_movement_id
 * @property int|null $executed_by
 * @property Carbon|null $executed_at
 */
class ExpenseRequest extends Model
{
    use BelongsToCompany;

    /** @use HasFactory<ExpenseRequestFactory> */
    use HasFactory;

    use HasUuid;

    protected $guarded = ['id', 'uuid', 'company_id'];

    protected function casts(): array
    {
        return [
            'status' => ExpenseRequestStatus::class,
            'currency' => Currency::class,
            'amount' => 'integer',
            'submitted_at' => 'datetime',
            'first_approved_at' => 'datetime',
            'second_approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'executed_at' => 'datetime',
        ];
    }

    protected static function newFactory(): ExpenseRequestFactory
    {
        return ExpenseRequestFactory::new();
    }

    public function money(): Money
    {
        return Money::of($this->amount, $this->currency);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<CashRegister, $this>
     */
    public function register(): BelongsTo
    {
        return $this->belongsTo(CashRegister::class, 'cash_register_id');
    }

    /**
     * @return BelongsTo<CashMovement, $this>
     */
    public function movement(): BelongsTo
    {
        return $this->belongsTo(CashMovement::class, 'cash_movement_id');
    }

    /**
     * @return MorphMany<Document, $this>
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * @return HasMany<ExpenseRequestEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(ExpenseRequestEvent::class)->orderBy('created_at');
    }
}
