<?php

declare(strict_types=1);

namespace App\Modules\Sales\Services;

use App\Modules\Sales\Models\SaleNumberSequence;
use App\Modules\Tenancy\Models\Company;
use Illuminate\Support\Facades\DB;

/**
 * Numérotation chronologique continue par entreprise et année civile (R-SAL-03).
 *
 * Verrouille uniquement la ligne de séquence (pas companies) pour éviter un
 * deadlock avec les mouvements de caisse qui touchent register/session puis
 * une FK company_id dans la même transaction de finalisation.
 */
final class SaleNumberGenerator
{
    public function next(Company $company): string
    {
        $year = (int) now($company->timezone)->format('Y');

        return DB::transaction(function () use ($company, $year): string {
            $seq = $this->lockSequence($company, $year);

            $seq->last_number++;
            $seq->save();

            return sprintf('VTE-%d-%06d', $year, $seq->last_number);
        });
    }

    private function lockSequence(Company $company, int $year): SaleNumberSequence
    {
        /** @var SaleNumberSequence|null $seq */
        $seq = SaleNumberSequence::query()
            ->where('company_id', $company->id)
            ->where('year', $year)
            ->lockForUpdate()
            ->first();

        if ($seq !== null) {
            return $seq;
        }

        // insertOrIgnore : sur PostgreSQL un INSERT unique en échec n'avorte pas
        // la transaction (contrairement à un catch UniqueConstraintViolationException).
        $now = now();
        SaleNumberSequence::query()->insertOrIgnore([
            'company_id' => $company->id,
            'year' => $year,
            'last_number' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return SaleNumberSequence::query()
            ->where('company_id', $company->id)
            ->where('year', $year)
            ->lockForUpdate()
            ->firstOrFail();
    }
}
