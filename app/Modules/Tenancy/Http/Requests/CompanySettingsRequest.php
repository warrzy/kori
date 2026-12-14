<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Requests;

use App\Modules\Core\Enums\Currency;
use App\Modules\Core\Enums\OhadaCountry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CompanySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // middleware can:company.manage
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'legal_form' => ['nullable', 'string', 'max:50'],
            'country' => ['required', Rule::enum(OhadaCountry::class)],
            'currency' => ['required', Rule::enum(Currency::class)],
            'timezone' => ['required', 'timezone:all'],
            'rccm' => ['nullable', 'string', 'max:60'],
            'tax_id' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+().\s-]{6,30}$/'],
            'email' => ['nullable', 'email', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'raison sociale',
            'legal_form' => 'forme juridique',
            'country' => 'pays',
            'currency' => 'devise',
            'timezone' => 'fuseau horaire',
            'rccm' => 'RCCM',
            'tax_id' => 'identifiant fiscal',
            'address' => 'adresse',
            'city' => 'ville',
            'phone' => 'téléphone',
            'email' => 'e-mail',
        ];
    }
}
