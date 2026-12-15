<?php

declare(strict_types=1);

namespace App\Modules\Core\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Filtre toutes les requêtes sur l'entreprise active (R-ENT-01).
 * Échec fermé : sans entreprise active, aucune ligne n'est renvoyée.
 *
 * @template TModel of Model
 *
 * @implements Scope<TModel>
 */
final class CompanyScope implements Scope
{
    /**
     * @param  Builder<TModel>  $builder
     * @param  TModel  $model
     */
    public function apply(Builder $builder, Model $model): void
    {
        $companyId = app(CurrentCompany::class)->id();

        if ($companyId === null) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($model->qualifyColumn('company_id'), $companyId);
    }
}
