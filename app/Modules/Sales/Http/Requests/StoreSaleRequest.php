<?php

declare(strict_types=1);

namespace App\Modules\Sales\Http\Requests;

use App\Modules\Core\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

final class StoreSaleRequest extends FormRequest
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
            'customer_label' => ['nullable', 'string', 'max:180'],
            'note' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.label' => ['required', 'string', 'max:180'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'lines.*.unit_price' => ['required', 'integer', 'min:1', 'max:'.Money::MAX_AMOUNT],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lines.required' => 'Ajoutez au moins une ligne de vente.',
            'lines.*.label.required' => 'Le libellé de ligne est obligatoire.',
            'lines.*.quantity.min' => 'La quantité doit être au moins 1.',
            'lines.*.unit_price.min' => 'Le prix unitaire doit être positif.',
        ];
    }
}
