<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

/**
 * Jeton Sanctum. Le porteur (utilisateur ou terminal POS) est résolu sans le scope d'entreprise :
 * au moment de l'authentification aucune entreprise n'est encore active, et le scope en échec fermé
 * rendrait les terminaux introuvables. L'entreprise est ensuite imposée par les middlewares
 * « company » (utilisateurs) et « terminal » (terminaux).
 */
class PersonalAccessToken extends SanctumPersonalAccessToken
{
    /**
     * @return MorphTo<Model, $this>
     */
    public function tokenable(): MorphTo
    {
        return $this->morphTo('tokenable')->withoutGlobalScopes();
    }
}
