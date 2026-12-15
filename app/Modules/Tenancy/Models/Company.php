<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Models;

use App\Models\User;
use App\Modules\Core\Enums\Currency;
use App\Modules\Core\Enums\OhadaCountry;
use App\Modules\Core\Tenancy\HasUuid;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Entreprise cliente (locataire). Racine de l'isolation (R-ENT-01).
 *
 * @property int $id
 * @property string $uuid
 * @property string $name
 * @property string|null $legal_form
 * @property OhadaCountry $country
 * @property Currency $currency
 * @property string $timezone
 * @property string|null $rccm
 * @property string|null $tax_id
 * @property string|null $address
 * @property string|null $city
 * @property string|null $phone
 * @property string|null $email
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    use HasUuid;

    protected $fillable = [
        'name', 'legal_form', 'country', 'currency', 'timezone',
        'rccm', 'tax_id', 'address', 'city', 'phone', 'email',
    ];

    protected function casts(): array
    {
        return [
            'country' => OhadaCountry::class,
            'currency' => Currency::class,
        ];
    }

    protected static function newFactory(): CompanyFactory
    {
        return CompanyFactory::new();
    }

    /**
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * @return BelongsToMany<User, $this, Membership>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(Membership::class)
            ->withPivot(['id', 'role', 'is_active'])
            ->withTimestamps();
    }
}
