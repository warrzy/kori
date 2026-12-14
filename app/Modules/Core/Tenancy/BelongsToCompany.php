<?php

declare(strict_types=1);

namespace App\Modules\Core\Tenancy;

use App\Modules\Tenancy\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * À utiliser sur tout modèle métier (CLAUDE.md §2.4).
 *
 * @mixin Model
 *
 * @property int $company_id
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new CompanyScope);

        static::creating(function (Model $model): void {
            if (empty($model->getAttribute('company_id'))) {
                $model->setAttribute('company_id', app(CurrentCompany::class)->getOrFail()->id);
            }
        });

        // Une ligne ne change jamais d'entreprise.
        static::updating(function (Model $model): void {
            if ($model->isDirty('company_id')) {
                throw new LogicException('Une donnée métier ne peut pas changer d\'entreprise.');
            }
        });
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
