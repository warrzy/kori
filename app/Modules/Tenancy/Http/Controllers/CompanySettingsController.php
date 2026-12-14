<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Enums\Currency;
use App\Modules\Core\Enums\OhadaCountry;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Tenancy\Actions\UpdateCompanySettings;
use App\Modules\Tenancy\Http\Requests\CompanySettingsRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class CompanySettingsController extends Controller
{
    public function __construct(private readonly CurrentCompany $current) {}

    public function edit(): Response
    {
        $company = $this->current->getOrFail();

        return Inertia::render('Company/Settings', [
            'company' => [
                'name' => $company->name,
                'legal_form' => $company->legal_form,
                'country' => $company->country->value,
                'currency' => $company->currency->value,
                'timezone' => $company->timezone,
                'rccm' => $company->rccm,
                'tax_id' => $company->tax_id,
                'address' => $company->address,
                'city' => $company->city,
                'phone' => $company->phone,
                'email' => $company->email,
            ],
            'countries' => OhadaCountry::options(),
            'currencies' => Currency::options(),
            'timezones' => ['Africa/Abidjan', 'Africa/Lagos', 'Africa/Kinshasa', 'Africa/Lubumbashi', 'Indian/Comoro'],
            'currencyLocked' => UpdateCompanySettings::currencyLocked($company),
        ]);
    }

    public function update(CompanySettingsRequest $request, UpdateCompanySettings $action): RedirectResponse
    {
        $action->handle($this->current->getOrFail(), $request->validated());

        return back()->with('success', 'Les paramètres de l\'entreprise sont enregistrés.');
    }
}
