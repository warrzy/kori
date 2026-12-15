<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Models;

use App\Models\User;
use App\Modules\Core\Tenancy\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Média du site (stockage privé, accès contrôlé).
 *
 * @property int $id
 * @property string $uuid
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string $mime
 * @property int $size
 * @property string|null $alt
 * @property int|null $uploaded_by
 */
class SiteMedia extends Model
{
    use HasUuid;

    protected $table = 'site_media';

    protected $fillable = [
        'disk', 'path', 'original_name', 'mime', 'size', 'alt', 'uploaded_by',
    ];

    protected function casts(): array
    {
        return ['size' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime, 'image/');
    }

    /**
     * @return array<string, mixed>
     */
    public function toPresentation(): array
    {
        return [
            'uuid' => $this->uuid,
            'original_name' => $this->original_name,
            'mime' => $this->mime,
            'size' => $this->size,
            'alt' => $this->alt,
            'is_image' => $this->isImage(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    public function absolutePath(): string
    {
        return Storage::disk($this->disk)->path($this->path);
    }
}
