<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Models;

use App\Modules\Cash\Models\CashRegister;
use App\Modules\Core\Tenancy\BelongsToCompany;
use App\Modules\Core\Tenancy\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

/**
 * Terminal de caisse physique (POS Windows/Android, tablette, PC). Authentifié par un jeton dédié
 * (capacité « terminal ») obtenu par appairage avec un code temporaire (R-POS-02).
 *
 * @property int $id
 * @property string $uuid
 * @property int $company_id
 * @property int|null $cash_register_id
 * @property string $name
 * @property string|null $serial_number
 * @property string|null $os
 * @property string|null $app_version
 * @property string|null $agent_version
 * @property string $status
 * @property string|null $activation_code_hash
 * @property Carbon|null $activation_expires_at
 * @property Carbon|null $activated_at
 * @property Carbon|null $last_seen_at
 * @property Carbon|null $last_sync_at
 * @property Carbon|null $revoked_at
 * @property array<string, mixed>|null $hardware_config
 * @property Carbon $created_at
 * @property-read CashRegister|null $register
 */
class PosTerminal extends Model
{
    use BelongsToCompany;
    use HasApiTokens;
    use HasUuid;

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_ACTIVE = 'active';

    public const string STATUS_SUSPENDED = 'suspended';

    public const string STATUS_REVOKED = 'revoked';

    public const string TOKEN_ABILITY = 'terminal';

    protected $fillable = ['cash_register_id', 'name', 'serial_number', 'os', 'app_version', 'agent_version', 'status', 'hardware_config'];

    protected $hidden = ['activation_code_hash'];

    protected function casts(): array
    {
        return [
            'activation_expires_at' => 'datetime',
            'activated_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'last_sync_at' => 'datetime',
            'revoked_at' => 'datetime',
            'hardware_config' => 'array',
        ];
    }

    /**
     * @return BelongsTo<CashRegister, $this>
     */
    public function register(): BelongsTo
    {
        return $this->belongsTo(CashRegister::class, 'cash_register_id');
    }

    /**
     * @return HasMany<PosPeripheral, $this>
     */
    public function peripherals(): HasMany
    {
        return $this->hasMany(PosPeripheral::class);
    }

    /**
     * @return HasMany<PosTerminalEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(PosTerminalEvent::class);
    }

    public function isOnline(): bool
    {
        return $this->last_seen_at !== null && $this->last_seen_at->gt(now()->subMinutes(5));
    }

    /**
     * @return array<string, mixed>
     */
    public function toPresentation(): array
    {
        return [
            'uuid' => $this->uuid,
            'name' => $this->name,
            'serial_number' => $this->serial_number,
            'os' => $this->os,
            'app_version' => $this->app_version,
            'agent_version' => $this->agent_version,
            'status' => $this->status,
            'status_label' => ['pending' => 'En attente d\'activation', 'active' => 'Actif', 'suspended' => 'Suspendu', 'revoked' => 'Révoqué'][$this->status] ?? $this->status,
            'online' => $this->isOnline(),
            'register' => $this->relationLoaded('register') && $this->register !== null ? ['uuid' => $this->register->uuid, 'code' => $this->register->code, 'name' => $this->register->name] : null,
            'activation_expires_at' => $this->activation_expires_at?->toIso8601String(),
            'activated_at' => $this->activated_at?->toIso8601String(),
            'last_seen_at' => $this->last_seen_at?->toIso8601String(),
            'last_sync_at' => $this->last_sync_at?->toIso8601String(),
            'peripherals' => $this->relationLoaded('peripherals') ? $this->peripherals->map(fn (PosPeripheral $p) => $p->toPresentation())->values()->all() : [],
        ];
    }
}
