<?php

declare(strict_types=1);

namespace App\Modules\Cash\Models;

use App\Models\User;
use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Core\Enums\Currency;
use App\Modules\Core\Tenancy\BelongsToCompany;
use App\Modules\Core\Tenancy\HasUuid;
use Database\Factories\CashRegisterFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Caisse physique d'une entreprise.
 *
 * @property int $id
 * @property string $uuid
 * @property int $company_id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property string $account_code
 * @property Currency $currency
 * @property bool $is_active
 * @property int|null $cash_ceiling
 * @property int|null $cash_alert_threshold
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read CashSession|null $openSession
 * @property-read CashSession|null $lastSession
 */
class CashRegister extends Model
{
    use BelongsToCompany;

    /** @use HasFactory<CashRegisterFactory> */
    use HasFactory;

    use HasUuid;

    public const string DEFAULT_ACCOUNT = '571';

    public const string ACCOUNT_PATTERN = '/^57\d{0,6}$/';

    public const string CODE_PATTERN = '/^[A-Z0-9][A-Z0-9-]{1,19}$/';

    protected $fillable = [
        'code',
        'name',
        'description',
        'account_code',
        'currency',
        'is_active',
        'cash_ceiling',
        'cash_alert_threshold',
    ];

    protected function casts(): array
    {
        return [
            'currency' => Currency::class,
            'is_active' => 'boolean',
            'cash_ceiling' => 'integer',
            'cash_alert_threshold' => 'integer',
        ];
    }

    protected static function newFactory(): CashRegisterFactory
    {
        return CashRegisterFactory::new();
    }

    /**
     * Caissiers affectés (R-CAI-05).
     *
     * @return BelongsToMany<User, $this>
     */
    public function cashiers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'cash_register_user')
            ->withPivot('company_id')
            ->withTimestamps();
    }

    /**
     * @return HasMany<CashSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(CashSession::class);
    }

    /**
     * @return HasOne<CashSession, $this>
     */
    public function openSession(): HasOne
    {
        return $this->hasOne(CashSession::class)->where('status', CashSessionStatus::Open->value);
    }

    /**
     * @return HasOne<CashSession, $this>
     */
    public function lastSession(): HasOne
    {
        return $this->hasOne(CashSession::class)->latestOfMany('sequence');
    }

    public function isAssignedTo(User $user): bool
    {
        return $this->cashiers()->whereKey($user->id)->exists();
    }

    /**
     * @param  Builder<CashRegister>  $query
     */
    public function scopeAssignedTo(Builder $query, User $user): void
    {
        $query->whereHas('cashiers', fn (Builder $q) => $q->whereKey($user->id));
    }

    /**
     * @param  Builder<CashRegister>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
