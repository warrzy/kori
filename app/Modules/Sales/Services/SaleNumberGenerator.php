<?php

declare(strict_types=1);

namespace App\Modules\Sales\Services;

use App\Modules\Sales\Models\SaleNumberSequence;
use App\Modules\Tenancy\Models\Company;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Numérotation chronologique continue par entreprise et année civile (R-SAL-03).
 */
final class SaleNumberGenerator
{
    public function next(Company $company): string
    {
        $year = (int) now($company->timezone)->format('Y');

        return DB::transaction(function () use ($company, $year): string {
            // Sérialise la 1re insertion de l'année (évite UniqueConstraintViolation).
            Company::query()->whereKey($company->id)->lockForUpdate()->firstOrFail();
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

        try {
            $seq = new SaleNumberSequence([
                'year' => $year,
                'last_number' => 0,
            ]);
            $seq->company_id = $company->id;
            $seq->save();
        } catch (UniqueConstraintViolationException) {
            // Course concurrente sur la 1re vente de l'année : reprendre le verrou.
        }

        return SaleNumberSequence::query()
            ->where('company_id', $company->id)
            ->where('year', $year)
            ->lockForUpdate()
            ->firstOrFail();
    }
}
