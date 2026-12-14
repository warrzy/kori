<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Contracts\CurrencyChangeGuard;
use App\Modules\Core\Enums\Currency;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use App\Modules\Tenancy\Events\CompanyCurrencyChanged;
use App\Modules\Tenancy\Models\Company;
use App\Modules\Tenancy\Providers\TenancyServiceProvider;
use Illuminate\Support\Facades\DB;

final readonly class UpdateCompanySettings
{
    public function __construct(private AuditLogger $audit) {}

    /** R-ENT-04 */
    public static function currencyLocked(Company $company): bool
    {
        /** @var iterable<CurrencyChangeGuard> $guards */
        $guards = app()->tagged(TenancyServiceProvider::CURRENCY_GUARDS_TAG);
        foreach ($guards as $guard) {
            if ($guard->blocksCurrencyChange($company)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Company $company, array $data): Company
    {
        return DB::transaction(function () use ($company, $data): Company {
            $company->fill($data);
            $currencyChanged = $company->isDirty('currency');

            if ($currencyChanged && self::currencyLocked($company)) {
                throw BusinessRuleViolation::of('R-ENT-04', 'currency', 'La devise ne peut plus être modifiée : des sessions de caisse existent déjà.');
            }

            $changes = $company->getDirty();
            $company->save();

            if ($currencyChanged) {
                /** @var Currency $currency */
                $currency = $company->currency;
                CompanyCurrencyChanged::dispatch($company, $currency);
            }

            if ($changes !== []) {
                $this->audit->log('company.updated', $company, ['changes' => array_keys($changes)]);
            }

            return $company;
        });
    }
}
