<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Services;

use App\Modules\Expenses\Models\ExpenseRequest;
use App\Modules\Tenancy\Models\Company;
use Illuminate\Support\Facades\DB;

final class ExpenseReferenceGenerator
{
    public function next(int $companyId): string
    {
        return DB::transaction(function () use ($companyId): string {
            Company::query()->whereKey($companyId)->lockForUpdate()->firstOrFail();

            $last = ExpenseRequest::query()
                ->withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->value('id');

            return sprintf('DEP-%05d', ((int) $last) + 1);
        });
    }
}
