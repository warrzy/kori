<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Models;

use App\Modules\Core\Tenancy\BelongsToCompany;
use App\Modules\Core\Tenancy\HasUuid;
use App\Modules\Hardware\Enums\ConnectionType;
use App\Modules\Hardware\Enums\PeripheralType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $uuid
 * @property int $company_id
 * @property int $pos_terminal_id
 * @property PeripheralType $type
 * @property string $driver
 * @property ConnectionType $connection
 * @property string $name
 * @property string|null $model
 * @property string|null $serial_number
 * @property array<string, mixed>|null $config
 * @property bool $is_active
 * @property string|null $last_status
 * @property Carbon|null $last_status_at
 */
class PosPeripheral extends Model
{
    use BelongsToCompany;
    use HasUuid;

    protected $fillable = ['pos_terminal_id', 'type', 'driver', 'connection', 'name', 'model', 'serial_number', 'config', 'is_active', 'last_status', 'last_status_at'];

    protected function casts(): array
    {
        return [
            'type' => PeripheralType::class,
            'connection' => ConnectionType::class,
            'config' => 'array',
            'is_active' => 'boolean',
            'last_status_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<PosTerminal, $this>
     */
    public function terminal(): BelongsTo
    {
        return $this->belongsTo(PosTerminal::class, 'pos_terminal_id');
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
            'driver' => $this->driver,
            'connection' => $this->connection->value,
            'connection_label' => $this->connection->label(),
            'name' => $this->name,
            'model' => $this->model,
            'serial_number' => $this->serial_number,
            'is_active' => $this->is_active,
            'last_status' => $this->last_status,
            // config : jamais exposé tel quel (adresses réseau internes) ; seulement la largeur papier.
            'paper_width' => $this->config['paper_width'] ?? null,
        ];
    }
}
