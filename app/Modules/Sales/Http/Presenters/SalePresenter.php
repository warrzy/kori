<?php

declare(strict_types=1);

namespace App\Modules\Sales\Http\Presenters;

use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleLine;

final class SalePresenter
{
    public function __construct(private CurrentCompany $currentCompany) {}

    /**
     * @return array<string, mixed>
     */
    public function summary(Sale $sale): array
    {
        $company = $this->currentCompany->get();
        $timezone = $company !== null ? $company->timezone : 'Africa/Abidjan';

        return [
            'uuid' => $sale->uuid,
            'number' => $sale->number,
            'status' => $sale->status->value,
            'status_label' => $sale->status->label(),
            'customer_label' => $sale->customer_label,
            'total' => $sale->total()->jsonSerialize(),
            'payment_method' => $sale->payment_method?->value,
            'payment_method_label' => $sale->payment_method?->label(),
            'finalized_at' => $sale->finalized_at?->timezone($timezone)->format('d/m/Y H:i'),
            'creator' => $sale->creator ? ['name' => $sale->creator->name] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(Sale $sale): array
    {
        return [
            ...$this->summary($sale),
            'note' => $sale->note,
            'currency' => $sale->currency->value,
            'subtotal' => $sale->total()->jsonSerialize(),
            'lines' => $sale->lines->map(fn (SaleLine $line): array => [
                'uuid' => $line->uuid,
                'label' => $line->label,
                'quantity' => $line->quantity,
                'unit_price' => $line->unitMoney($sale)->jsonSerialize(),
                'line_total' => $line->totalMoney($sale)->jsonSerialize(),
            ])->all(),
            'register' => $sale->register ? [
                'uuid' => $sale->register->uuid,
                'name' => $sale->register->name,
                'code' => $sale->register->code,
            ] : null,
            'movement' => $sale->movement ? [
                'uuid' => $sale->movement->uuid,
                'number' => $sale->movement->number,
            ] : null,
        ];
    }
}
