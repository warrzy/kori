<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Models;

use App\Modules\CashMovements\Enums\CategoryDirection;
use App\Modules\Core\Tenancy\BelongsToCompany;
use App\Modules\Core\Tenancy\HasUuid;
use Database\Factories\MovementCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $uuid
 * @property int $company_id
 * @property string $code
 * @property string $name
 * @property CategoryDirection $direction
 * @property bool $is_active
 */
class MovementCategory extends Model
{
    use BelongsToCompany;

    /** @use HasFactory<MovementCategoryFactory> */
    use HasFactory;

    use HasUuid;

    protected $guarded = ['id', 'uuid', 'company_id'];

    protected function casts(): array
    {
        return [
            'direction' => CategoryDirection::class,
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): MovementCategoryFactory
    {
        return MovementCategoryFactory::new();
    }

    /**
     * @return HasMany<CashMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(CashMovement::class, 'category_id');
    }
}
