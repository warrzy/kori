<?php

declare(strict_types=1);

namespace App\Modules\Core\Tenancy;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Identifiant public et de synchronisation (préparation hors connexion, LOT 11).
 * Utilisé comme clé de liaison de route pour ne jamais exposer d'identifiant séquentiel.
 *
 * @mixin Model
 *
 * @property string $uuid
 */
trait HasUuid
{
    public static function bootHasUuid(): void
    {
        static::creating(function (Model $model): void {
            if (empty($model->getAttribute('uuid'))) {
                $model->setAttribute('uuid', (string) Str::uuid7());
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
