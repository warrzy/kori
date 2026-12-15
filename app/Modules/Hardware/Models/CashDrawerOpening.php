<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Models;

use App\Models\User;
use App\Modules\Core\Tenancy\BelongsToCompany;
use App\Modules\Core\Tenancy\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Ouverture du tiroir-caisse (R-POS-04), en ajout seul.
 *
 * @property int $id
 * @property string $uuid
 * @property int $company_id
 * @property int $cash_register_id
 * @property int|null $cash_session_id
 * @property int|null $pos_terminal_id
 * @property int $user_id
 * @property string $reason
 * @property string|null $justification
 * @property string $result
 * @property string|null $error_code
 * @property bool $simulated
 * @property Carbon $created_at
 * @property-read User $user
 */
class CashDrawerOpening extends Model
{
    use BelongsToCompany;
    use HasUuid;

    public const UPDATED_AT = null;

    public const array REASONS = [
        'manual' => 'Ouverture manuelle',
        'cash_sale' => 'Vente en espèces',
        'session_open' => 'Ouverture de session',
        'session_close' => 'Clôture de session',
        'test' => 'Test du matériel',
    ];

    protected $fillable = ['cash_register_id', 'cash_session_id', 'pos_terminal_id', 'user_id', 'reason', 'justification', 'result', 'error_code', 'simulated'];

    protected function casts(): array
    {
        return ['simulated' => 'boolean', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('L\'historique du tiroir-caisse est en ajout seul.'));
        static::deleting(fn () => throw new LogicException('L\'historique du tiroir-caisse est en ajout seul.'));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
