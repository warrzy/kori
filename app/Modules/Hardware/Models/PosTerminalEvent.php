<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Models;

use App\Modules\Core\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Historique des événements d'un terminal (appairage, révocation, erreurs matérielles…).
 *
 * @property int $id
 * @property int $company_id
 * @property int $pos_terminal_id
 * @property int|null $user_id
 * @property string $type
 * @property array<string, mixed>|null $payload
 * @property Carbon $created_at
 */
class PosTerminalEvent extends Model
{
    use BelongsToCompany;

    public const UPDATED_AT = null;

    protected $fillable = ['pos_terminal_id', 'user_id', 'type', 'payload'];

    protected function casts(): array
    {
        return ['payload' => 'array', 'created_at' => 'datetime'];
    }
}
