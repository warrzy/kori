<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Models;

use App\Modules\Core\Tenancy\BelongsToCompany;
use App\Modules\Tenancy\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Paramètres du workflow de validation des dépenses (R-WF-01).
 *
 * @property int $id
 * @property int $company_id
 * @property int $tier_one_threshold
 * @property int $tier_two_threshold
 * @property bool $prevent_self_approval
 * @property bool $require_justificatif
 */
class ExpenseWorkflowSetting extends Model
{
    use BelongsToCompany;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tier_one_threshold' => 'integer',
            'tier_two_threshold' => 'integer',
            'prevent_self_approval' => 'boolean',
            'require_justificatif' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public static function forCompany(Company $company): self
    {
        return self::query()->firstOrCreate(
            ['company_id' => $company->id],
            [
                'tier_one_threshold' => 10_000,
                'tier_two_threshold' => 100_000,
                'prevent_self_approval' => true,
                'require_justificatif' => true,
            ],
        );
    }
}
