<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Models;

use App\Models\User;
use App\Modules\Core\Authorization\Role;
use App\Modules\Core\Tenancy\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * Adhésion d'un utilisateur à une entreprise, portant son rôle (R-ROL-01).
 *
 * Exception documentée au trait BelongsToCompany : c'est la table de liaison
 * qui permet justement de déterminer l'entreprise active. Elle est toujours
 * interrogée via $company->memberships() ou $user->memberships().
 *
 * @property int $id
 * @property string $uuid
 * @property int $company_id
 * @property int $user_id
 * @property Role $role
 * @property bool $is_active
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User $user
 * @property-read Company $company
 */
class Membership extends Pivot
{
    use HasUuid;

    protected $table = 'company_user';

    public $incrementing = true;

    protected $fillable = ['company_id', 'user_id', 'role', 'is_active'];

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @param  Builder<Membership>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
