<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Models\User;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use App\Modules\Core\Support\Money;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Sales\Enums\SaleStatus;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleLine;
use Illuminate\Support\Facades\DB;

final readonly class SaveSaleDraft
{
    public function __construct(
        private AuditLogger $audit,
        private CurrentCompany $currentCompany,
    ) {}

    /**
     * @param  array{
     *   customer_label?: string|null,
     *   note?: string|null,
     *   lines: list<array{label: string, quantity: int, unit_price: int}>
     * }  $data
     */
    public function handle(?Sale $sale, User $user, array $data): Sale
    {
        $lines = $data['lines'];
        if ($lines === []) {
            throw BusinessRuleViolation::of('R-SAL-01', 'lines', 'Au moins une ligne de vente est obligatoire.');
        }

        return DB::transaction(function () use ($sale, $user, $data, $lines): Sale {
            if ($sale !== null) {
                /** @var Sale $sale */
                $sale = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();

                if ($sale->status->isImmutable() || $sale->status !== SaleStatus::Draft) {
                    throw BusinessRuleViolation::of('R-SAL-04', 'status', 'Une vente finalisée est immuable.');
                }
            }

            $company = $this->currentCompany->getOrFail();
            // Nouvelle vente : devise entreprise ; mise à jour : conserve la devise du brouillon.
            $currency = $sale !== null ? $sale->currency : $company->currency;
            $subtotal = 0;
            $normalized = [];

            foreach ($lines as $i => $line) {
                $qty = (int) $line['quantity'];
                $unit = (int) $line['unit_price'];
                $label = trim((string) $line['label']);

                if ($label === '' || $qty < 1 || $unit < 1) {
                    throw BusinessRuleViolation::of(
                        'R-SAL-01',
                        'lines',
                        'Chaque ligne doit avoir un libellé, une quantité ≥ 1 et un prix unitaire > 0.',
                    );
                }

                if ($unit > Money::MAX_AMOUNT) {
                    throw BusinessRuleViolation::of('R-GEN-02', 'unit_price', 'Montant hors limites.');
                }

                $lineTotal = $qty * $unit;
                if ($lineTotal > Money::MAX_AMOUNT || ($subtotal + $lineTotal) > Money::MAX_AMOUNT) {
                    throw BusinessRuleViolation::of('R-GEN-02', 'total', 'Montant hors limites.');
                }

                $subtotal += $lineTotal;
                $normalized[] = [
                    'position' => $i + 1,
                    'label' => $label,
                    'quantity' => $qty,
                    'unit_price' => $unit,
                    'line_total' => $lineTotal,
                ];
            }

            $payload = [
                'status' => SaleStatus::Draft,
                'currency' => $currency,
                'subtotal_amount' => $subtotal,
                'tax_amount' => 0,
                'total_amount' => $subtotal,
                'customer_label' => $data['customer_label'] ?? null,
                'note' => $data['note'] ?? null,
            ];

            if ($sale === null) {
                $sale = new Sale($payload);
                $sale->created_by = $user->id;
                $sale->save();
                $this->audit->log('sale.created', $sale);
            } else {
                $sale->fill($payload)->save();
                $sale->lines()->delete();
                $this->audit->log('sale.updated', $sale);
            }

            foreach ($normalized as $row) {
                $line = new SaleLine($row);
                $line->sale_id = $sale->id;
                $line->save();
            }

            return $sale->fresh(['lines', 'creator']);
        });
    }
}
