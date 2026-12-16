<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Modules\Core\Authorization\Role;
use App\Modules\Core\Enums\Currency;
use App\Modules\Sales\Enums\SaleStatus;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleLine;
use App\Modules\Tenancy\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
final class SaleFactory extends Factory
{
    protected $model = Sale::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'status' => SaleStatus::Draft,
            'currency' => Currency::XOF,
            'subtotal_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 0,
            'customer_label' => 'Client comptoir',
            'note' => null,
        ];
    }

    public function forCompany(Company $company, ?User $creator = null): self
    {
        return $this->state(function () use ($company, $creator): array {
            $user = $creator ?? CompanyFactory::addMember($company, Role::Cashier);

            return [
                'company_id' => $company->id,
                'created_by' => $user->id,
            ];
        });
    }

    public function withLine(string $label = 'Article', int $qty = 1, int $unit = 1000): self
    {
        return $this->afterCreating(function (Sale $sale) use ($label, $qty, $unit): void {
            $total = $qty * $unit;
            $line = new SaleLine([
                'position' => 1,
                'label' => $label,
                'quantity' => $qty,
                'unit_price' => $unit,
                'line_total' => $total,
            ]);
            $line->sale_id = $sale->id;
            $line->company_id = $sale->company_id;
            $line->save();

            $sale->fill([
                'subtotal_amount' => $total,
                'total_amount' => $total,
            ])->save();
        });
    }
}
