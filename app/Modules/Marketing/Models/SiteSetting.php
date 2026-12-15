<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Paramètre clé/valeur du site commercial.
 *
 * @property int $id
 * @property string $key
 * @property mixed $value
 */
class SiteSetting extends Model
{
    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $row = static::query()->where('key', $key)->first();

        return $row !== null ? $row->value : $default;
    }

    public static function putValue(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
