<?php

declare(strict_types=1);

namespace App\Modules\Platform\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Paramètre de la plateforme. « secret » est chiffré (APP_KEY) et n'est jamais sérialisé.
 *
 * @property int $id
 * @property string $key
 * @property mixed $value
 * @property string|null $secret
 * @property Carbon $updated_at
 */
class PlatformSetting extends Model
{
    protected $fillable = ['key', 'value', 'secret'];

    protected $hidden = ['secret'];

    protected function casts(): array
    {
        return ['value' => 'json', 'secret' => 'encrypted'];
    }
}
