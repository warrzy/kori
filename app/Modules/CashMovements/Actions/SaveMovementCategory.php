<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Actions;

use App\Modules\CashMovements\Enums\CategoryDirection;
use App\Modules\CashMovements\Models\MovementCategory;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use Illuminate\Database\UniqueConstraintViolationException;

final readonly class SaveMovementCategory
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array{code: string, name: string, direction: string, is_active?: bool}  $data
     */
    public function handle(array $data, ?MovementCategory $category = null): MovementCategory
    {
        $code = strtoupper(trim($data['code']));
        if (! preg_match('/^[A-Z0-9][A-Z0-9-]{1,19}$/', $code)) {
            throw BusinessRuleViolation::of('R-MOV-07', 'code', 'Code invalide (2 à 20 caractères : lettres, chiffres, tirets).');
        }

        $payload = [
            'code' => $code,
            'name' => trim($data['name']),
            'direction' => CategoryDirection::from($data['direction']),
        ];

        if ($category === null) {
            $payload['is_active'] = array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : true;
        } elseif (array_key_exists('is_active', $data)) {
            // Mise à jour partielle : ne toucher is_active que s'il est fourni (réactivation possible).
            $payload['is_active'] = (bool) $data['is_active'];
        }

        try {
            if ($category === null) {
                $category = new MovementCategory($payload);
                $category->save();
                $this->audit->log('movement_category.created', $category, $payload);
            } else {
                $before = $category->only(['code', 'name', 'direction', 'is_active']);
                $category->fill($payload)->save();
                $this->audit->log('movement_category.updated', $category, ['before' => $before, 'after' => $category->only(['code', 'name', 'direction', 'is_active'])]);
            }
        } catch (UniqueConstraintViolationException) {
            throw BusinessRuleViolation::of('R-MOV-07', 'code', 'Ce code de catégorie existe déjà.');
        }

        return $category;
    }
}
