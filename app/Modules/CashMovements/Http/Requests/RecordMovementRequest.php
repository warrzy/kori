<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Http\Requests;

use App\Modules\CashMovements\Enums\MovementType;
use App\Modules\CashMovements\Enums\PaymentMethod;
use App\Modules\Core\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RecordMovementRequest extends FormRequest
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
        return [
            'register_uuid' => ['required', 'uuid'],
            'type' => ['required', Rule::enum(MovementType::class)],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'amount' => ['required', 'integer', 'min:1', 'max:'.Money::MAX_AMOUNT],
            'label' => ['required', 'string', 'min:2', 'max:200'],
            'note' => ['nullable', 'string', 'max:2000'],
            'category_uuid' => ['nullable', 'uuid'],
            'party_uuid' => ['nullable', 'uuid'],
            'client_reference' => ['nullable', 'uuid'],
            'attachment' => ['nullable', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png,webp'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Indiquez s\'il s\'agit d\'un encaissement ou d\'un décaissement.',
            'payment_method.required' => 'Choisissez le moyen de paiement.',
            'amount.required' => 'Le montant est obligatoire.',
            'amount.min' => 'Le montant doit être strictement positif.',
            'label.required' => 'Le libellé est obligatoire.',
            'attachment.max' => 'Le justificatif ne doit pas dépasser 5 Mo.',
            'attachment.mimes' => 'Formats acceptés : PDF, JPG, PNG, WEBP.',
        ];
    }
}
