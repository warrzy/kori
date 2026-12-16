<?php

declare(strict_types=1);

namespace App\Modules\Cash\Http\Requests;

use App\Modules\Cash\Models\CashRegister;
use App\Modules\Core\Tenancy\CurrentCompany;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

final class CashRegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var CashRegister|null $register */
        $register = $this->route('register');

        return $register instanceof CashRegister
            ? Gate::allows('update', $register)
            : Gate::allows('create', CashRegister::class);
    }

    protected function prepareForValidation(): void
    {
        $merge = [
            'code' => mb_strtoupper(trim((string) $this->input('code'))),
            'name' => trim((string) $this->input('name')),
            'account_code' => trim((string) ($this->input('account_code') ?: CashRegister::DEFAULT_ACCOUNT)),
        ];

        // Ne pas injecter null si la clé est absente (sinon update API efface plafond/seuil).
        if ($this->exists('cash_ceiling')) {
            $ceiling = $this->input('cash_ceiling');
            $merge['cash_ceiling'] = ($ceiling === '' || $ceiling === null) ? null : $ceiling;
        }
        if ($this->exists('cash_alert_threshold')) {
            $alert = $this->input('cash_alert_threshold');
            $merge['cash_alert_threshold'] = ($alert === '' || $alert === null) ? null : $alert;
        }

        $this->merge($merge);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var CashRegister|null $register */
        $register = $this->route('register');

        return [
            // R-CAI-01
            'code' => [
                'required', 'string', 'regex:'.CashRegister::CODE_PATTERN,
                Rule::unique('cash_registers', 'code')
                    ->where('company_id', app(CurrentCompany::class)->id())
                    ->ignore($register?->id),
            ],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            // R-CAI-02
            'account_code' => ['required', 'string', 'regex:'.CashRegister::ACCOUNT_PATTERN],
            'cashier_ids' => ['sometimes', 'array'],
            'cashier_ids.*' => ['integer'],
            // R-MOV-10 — plafond et seuil d'alerte (sometimes : absents = ne pas toucher).
            'cash_ceiling' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'cash_alert_threshold' => ['sometimes', 'nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'Le code ne contient que des majuscules, chiffres et tirets (2 à 20 caractères).',
            'code.unique' => 'Ce code de caisse est déjà utilisé dans votre entreprise.',
            'account_code.regex' => 'Le compte doit appartenir à la classe 57 du plan SYSCOHADA (ex. 571, 5711).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'code',
            'name' => 'libellé',
            'description' => 'description',
            'account_code' => 'compte SYSCOHADA',
            'cashier_ids' => 'caissiers',
            'cash_ceiling' => 'plafond de caisse',
            'cash_alert_threshold' => 'seuil d\'alerte',
        ];
    }
}
