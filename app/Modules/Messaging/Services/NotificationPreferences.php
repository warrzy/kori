<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Services;

use App\Modules\Messaging\Models\NotificationPreference;

/**
 * Résolution : préférence de l'utilisateur > défaut de l'entreprise > défaut du type (R-MSG-05).
 */
final class NotificationPreferences
{
    /**
     * @return array<string, array{label: string, category: string, configurable: bool, default: bool, status: string}>
     */
    public static function types(): array
    {
        /** @var array<string, array{label: string, category: string, configurable: bool, default: bool, status: string}> */
        return config('kori.notifications', []);
    }

    /**
     * @return array<string, array{label: string, category: string, configurable: bool, default: bool, status: string}>
     */
    public static function configurableTypes(): array
    {
        return array_filter(self::types(), fn (array $t) => $t['configurable'] && $t['status'] === 'implemented');
    }

    public function wants(?int $userId, ?int $companyId, string $type): bool
    {
        $definition = self::types()[$type] ?? null;
        if ($definition === null || ! $definition['configurable']) {
            return true; // e-mails de sécurité : toujours envoyés
        }

        if ($companyId !== null && $userId !== null) {
            $user = NotificationPreference::query()->where(['company_id' => $companyId, 'user_id' => $userId, 'type' => $type])->first();
            if ($user !== null) {
                return $user->mail;
            }
        }
        if ($companyId !== null) {
            $company = NotificationPreference::query()->where(['company_id' => $companyId, 'type' => $type])->whereNull('user_id')->first();
            if ($company !== null) {
                return $company->mail;
            }
        }

        return $definition['default'];
    }

    /**
     * @return array<string, bool>
     */
    public function forUser(int $userId, int $companyId): array
    {
        $values = [];
        foreach (array_keys(self::configurableTypes()) as $type) {
            $values[$type] = $this->wants($userId, $companyId, $type);
        }

        return $values;
    }

    /**
     * @return array<string, bool>
     */
    public function forCompany(int $companyId): array
    {
        $values = [];
        foreach (array_keys(self::configurableTypes()) as $type) {
            $values[$type] = $this->wants(null, $companyId, $type);
        }

        return $values;
    }

    /**
     * @param  array<string, bool>  $values
     */
    public function save(?int $userId, int $companyId, array $values): void
    {
        foreach (array_keys(self::configurableTypes()) as $type) {
            if (! array_key_exists($type, $values)) {
                continue;
            }
            NotificationPreference::query()->updateOrCreate(
                ['company_id' => $companyId, 'user_id' => $userId, 'type' => $type],
                ['mail' => (bool) $values[$type]],
            );
        }
    }
}
