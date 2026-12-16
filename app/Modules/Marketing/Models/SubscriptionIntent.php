<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Models;

use App\Modules\Core\Tenancy\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Parcours de souscription en 9 étapes — sans paiement réel (R-ABO-07, R-MKT-06).
 *
 * @property int $id
 * @property string $uuid
 * @property int $current_step
 * @property string|null $plan_code
 * @property string|null $billing_cycle
 * @property array<string, mixed>|null $data
 * @property string $status
 * @property string|null $email
 * @property string|null $company_name
 * @property string|null $ip_address
 * @property int|null $company_id
 * @property Carbon|null $acknowledged_at
 * @property Carbon|null $validated_at
 * @property Carbon|null $activated_at
 * @property Carbon|null $rejected_at
 * @property string|null $admin_note
 */
class SubscriptionIntent extends Model
{
    use HasUuid;

    public const int TOTAL_STEPS = 9;

    protected $fillable = [
        'current_step', 'plan_code', 'billing_cycle', 'data', 'status', 'email', 'company_name', 'ip_address',
        'company_id', 'acknowledged_at', 'validated_at', 'activated_at', 'rejected_at', 'admin_note',
    ];

    protected function casts(): array
    {
        return [
            'current_step' => 'integer',
            'data' => 'array',
            'acknowledged_at' => 'datetime',
            'validated_at' => 'datetime',
            'activated_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toPresentation(): array
    {
        return [
            'uuid' => $this->uuid,
            'current_step' => $this->current_step,
            'total_steps' => self::TOTAL_STEPS,
            'plan_code' => $this->plan_code,
            'billing_cycle' => $this->billing_cycle,
            'data' => $this->data ?? [],
            'status' => $this->status,
            'email' => $this->email,
            'company_name' => $this->company_name,
        ];
    }
}
