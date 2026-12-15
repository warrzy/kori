<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Platform\Models\PlatformSetting;
use Throwable;

/**
 * Lecture tolérante des paramètres plateforme (table absente pendant les migrations, etc.).
 */
final class PlatformSettingsReader
{
    public static function get(string $key, mixed $default = null): mixed
    {
        try {
            $setting = PlatformSetting::query()->where('key', $key)->first();
        } catch (Throwable) {
            return $default;
        }

        return $setting !== null ? $setting->value : $default;
    }
}
