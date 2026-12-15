<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Models;

use App\Modules\Core\Tenancy\HasUuid;
use App\Modules\Marketing\Enums\LeadStatus;
use App\Modules\Marketing\Enums\LeadType;
use Illuminate\Database\Eloquent\Model;

/**
 * Demande entrante (contact, démo, devis, partenariat).
 *
 * @property int $id
 * @property string $uuid
 * @property LeadType $type
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string|null $company_name
 * @property string|null $message
 * @property array<string, mixed>|null $payload
 * @property LeadStatus $status
 * @property string|null $ip_address
 */
class SiteLead extends Model
{
    use HasUuid;

    protected $fillable = [
        'type', 'name', 'email', 'phone', 'company_name', 'message', 'payload', 'status', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'type' => LeadType::class,
            'status' => LeadStatus::class,
            'payload' => 'array',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toPresentation(): array
    {
        return [
            'uuid' => $this->uuid,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'company_name' => $this->company_name,
            'message' => $this->message,
            'payload' => $this->payload ?? [],
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
