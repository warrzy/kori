<?php

declare(strict_types=1);

namespace App\Modules\Cash\Http\Requests;

use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Cash\Services\CashCount;
use App\Modules\Core\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Comptage d'ouverture ou de clôture (R-SES-02, R-SES-11).
 */
final class CashCountRequest extends FormRequest
{
    public function authorize(): bool
    {
        $session = $this->route('session');
        if ($session instanceof CashSession) {
            $session->loadMissing('register');

            return Gate::allows('close', $session);
        }

        $register = $this->route('register');

        return $register instanceof CashRegister && Gate::allows('openSession', $register);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => ['nullable', 'integer', 'min:0', 'max:'.Money::MAX_AMOUNT],
            'denominations' => ['nullable', 'array'],
            'denominations.*' => ['integer', 'min:0', 'max:'.CashCount::MAX_QUANTITY],
            'note' => ['nullable', 'string', 'max:1000'],
            'client_reference' => ['nullable', 'uuid'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'amount' => 'montant compté',
            'denominations' => 'billetage',
            'denominations.*' => 'quantité',
            'note' => 'justification',
            'client_reference' => 'référence client',
        ];
    }

    /**
     * @return array{amount: int|null, denominations: array<string, mixed>|null, note: string|null, client_reference: string|null}
     */
    public function countData(): array
    {
        $amount = $this->input('amount');
        $denominations = $this->input('denominations');

        return [
            'amount' => $amount === null || $amount === '' ? null : (int) $amount,
            'denominations' => is_array($denominations) ? $denominations : null,
            'note' => $this->filled('note') ? (string) $this->input('note') : null,
            'client_reference' => $this->filled('client_reference') ? (string) $this->input('client_reference') : null,
        ];
    }
}
