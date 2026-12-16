<?php

declare(strict_types=1);

namespace App\Modules\Sales\Models;

use App\Modules\Core\Support\Money;
use App\Modules\Core\Tenancy\BelongsToCompany;
use App\Modules\Core\Tenancy\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $uuid
 * @property int $company_id
 * @property int $sale_id
 * @property int $position
 * @property string $label
 * @property int $quantity
 * @property int $unit_price
 * @property int $line_total
 */
class SaleLine extends Model
{
    use BelongsToCompany;
    use HasUuid;

    protected $guarded = ['id', 'uuid', 'company_id'];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'quantity' => 'integer',
            'unit_price' => 'integer',
            'line_total' => 'integer',
        ];
    }

    /** @return BelongsTo<Sale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function unitMoney(Sale $sale): Money
    {
        return Money::of($this->unit_price, $sale->currency);
    }

    public function totalMoney(Sale $sale): Money
    {
        return Money::of($this->line_total, $sale->currency);
    }
}
