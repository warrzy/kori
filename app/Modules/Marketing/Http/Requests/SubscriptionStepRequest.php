<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SubscriptionStepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $step = (int) $this->input('step', 0);

        $rules = [
            'step' => ['required', 'integer', 'min:1', 'max:9'],
        ];

        return match ($step) {
            1 => $rules + ['acknowledged' => ['accepted']],
            2 => $rules + ['plan_code' => ['required', 'string', 'max:40']],
            3 => $rules + ['billing_cycle' => ['required', Rule::in(['monthly', 'yearly'])]],
            4 => $rules + [
                'company_name' => ['required', 'string', 'min:2', 'max:160'],
                'country' => ['required', 'string', 'max:80'],
                'city' => ['nullable', 'string', 'max:80'],
            ],
            5 => $rules + [
                'name' => ['required', 'string', 'min:2', 'max:120'],
                'email' => ['required', 'email:filter', 'max:255'],
                'phone' => ['nullable', 'string', 'max:40'],
            ],
            6 => $rules + [
                'admin_name' => ['required', 'string', 'min:2', 'max:120'],
                'admin_email' => ['required', 'email:filter', 'max:255'],
            ],
            7 => $rules + [
                'registers_needed' => ['required', 'integer', 'min:1', 'max:1000'],
                'users_needed' => ['required', 'integer', 'min:1', 'max:10000'],
            ],
            8 => $rules + ['confirmed' => ['accepted']],
            9 => $rules + ['finalize' => ['accepted']],
            default => $rules,
        };
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'acknowledged.accepted' => 'Veuillez confirmer que vous avez compris le parcours.',
            'plan_code.required' => 'Choisissez une offre.',
            'billing_cycle.required' => 'Choisissez une période.',
            'company_name.required' => 'Indiquez la raison sociale.',
            'country.required' => 'Indiquez le pays.',
            'name.required' => 'Indiquez un nom de contact.',
            'email.required' => 'Indiquez une adresse e-mail.',
            'admin_name.required' => 'Indiquez le nom de l\'administrateur.',
            'admin_email.required' => 'Indiquez l\'e-mail de l\'administrateur.',
            'registers_needed.required' => 'Indiquez le nombre de caisses prévu.',
            'users_needed.required' => 'Indiquez le nombre d\'utilisateurs prévu.',
            'confirmed.accepted' => 'Confirmez le récapitulatif pour continuer.',
            'finalize.accepted' => 'Confirmez l\'envoi de la demande.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function stepPayload(): array
    {
        $data = $this->validated();
        unset($data['step']);

        return $data;
    }
}
