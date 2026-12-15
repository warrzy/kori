<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Préférence d'envoi : user_id nul = valeur par défaut de l'entreprise (R-MSG-05).
 * Exception documentée au trait BelongsToCompany : toujours interrogée avec company_id explicite.
 *
 * @property int $id
 * @property int|null $company_id
 * @property int|null $user_id
 * @property string $type
 * @property bool $mail
 */
class NotificationPreference extends Model
{
    protected $fillable = ['company_id', 'user_id', 'type', 'mail'];

    protected function casts(): array
    {
        return ['mail' => 'boolean'];
    }
}
