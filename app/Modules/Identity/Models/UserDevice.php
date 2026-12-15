<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use App\Models\User;
use App\Modules\Core\Tenancy\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Appareil connecté à l'API (R-API-02). Donnée de l'utilisateur, non rattachée à une entreprise.
 *
 * @property int $id
 * @property string $uuid
 * @property int $user_id
 * @property int|null $token_id
 * @property string $device_id
 * @property string $name
 * @property string $platform
 * @property string|null $app_version
 * @property string|null $ip_address
 * @property Carbon|null $last_used_at
 * @property Carbon|null $revoked_at
 * @property Carbon $created_at
 * @property-read PersonalAccessToken|null $token
 */
class UserDevice extends Model
{
    use HasUuid;

    public const array PLATFORMS = ['android', 'ios', 'web', 'pwa', 'windows', 'linux', 'other'];

    protected $fillable = ['device_id', 'name', 'platform', 'app_version', 'ip_address', 'token_id', 'last_used_at', 'revoked_at'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<PersonalAccessToken, $this>
     */
    public function token(): BelongsTo
    {
        return $this->belongsTo(PersonalAccessToken::class, 'token_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function toPresentation(?int $currentTokenId = null): array
    {
        return [
            'uuid' => $this->uuid,
            'device_id' => $this->device_id,
            'name' => $this->name,
            'platform' => $this->platform,
            'app_version' => $this->app_version,
            'last_used_at' => ($this->token !== null ? $this->token->last_used_at : $this->last_used_at)?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'revoked' => $this->revoked_at !== null,
            'current' => $currentTokenId !== null && $this->token_id === $currentTokenId,
        ];
    }
}
