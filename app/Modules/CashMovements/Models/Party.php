<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Models;

use App\Modules\CashMovements\Enums\PartyType;
use App\Modules\Core\Tenancy\BelongsToCompany;
use App\Modules\Core\Tenancy\HasUuid;
use Database\Factories\PartyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tiers (client, fournisseur, autre) — référentiel LOT 02 (R-MOV-08).
 *
 * @property int $id
 * @property string $uuid
 * @property int $company_id
 * @property PartyType $type
 * @property string $name
 * @property string|null $reference
 * @property string|null $phone
 * @property string|null $email
 * @property bool $is_active
 */
class Party extends Model
{
    use BelongsToCompany;

    /** @use HasFactory<PartyFactory> */
    use HasFactory;

    use HasUuid;

    protected $guarded = ['id', 'uuid', 'company_id'];

    protected function casts(): array
    {
        return [
            'type' => PartyType::class,
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): PartyFactory
    {
        return PartyFactory::new();
    }

    /**
     * @return HasMany<CashMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(CashMovement::class, 'party_id');
    }
}
