<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Actions;

use App\Modules\CashMovements\Enums\PartyType;
use App\Modules\CashMovements\Models\Party;
use App\Modules\Core\Audit\AuditLogger;

final readonly class SaveParty
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array{type: string, name: string, reference?: string|null, phone?: string|null, email?: string|null, is_active?: bool}  $data
     */
    public function handle(array $data, ?Party $party = null): Party
    {
        $payload = [
            'type' => PartyType::from($data['type']),
            'name' => trim($data['name']),
            'reference' => self::nullable($data['reference'] ?? null),
            'phone' => self::nullable($data['phone'] ?? null),
            'email' => self::nullable($data['email'] ?? null),
        ];

        if ($party === null) {
            $payload['is_active'] = array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : true;
        } elseif (array_key_exists('is_active', $data)) {
            $payload['is_active'] = (bool) $data['is_active'];
        }

        if ($party === null) {
            $party = new Party($payload);
            $party->save();
            $this->audit->log('party.created', $party, $payload);
        } else {
            $before = $party->only(['type', 'name', 'reference', 'phone', 'email', 'is_active']);
            $party->fill($payload)->save();
            $this->audit->log('party.updated', $party, [
                'before' => $before,
                'after' => $party->only(['type', 'name', 'reference', 'phone', 'email', 'is_active']),
            ]);
        }

        return $party;
    }

    private static function nullable(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
