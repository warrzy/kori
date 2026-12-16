<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Models;

use App\Models\User;
use App\Modules\Core\Tenancy\BelongsToCompany;
use App\Modules\Core\Tenancy\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

/**
 * Pièce justificative GED (R-GED-01, R-GED-02).
 *
 * @property int $id
 * @property string $uuid
 * @property int $company_id
 * @property string $documentable_type
 * @property int $documentable_id
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string $mime
 * @property int $size
 * @property string $content_hash
 * @property int $uploaded_by
 */
class Document extends Model
{
    use BelongsToCompany;
    use HasUuid;

    protected $guarded = ['id', 'uuid', 'company_id'];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function absolutePath(): string
    {
        return Storage::disk($this->disk)->path($this->path);
    }

    public function verifyIntegrity(): bool
    {
        if (! Storage::disk($this->disk)->exists($this->path)) {
            return false;
        }

        $hash = hash_file('sha256', $this->absolutePath());

        return hash_equals($this->content_hash, $hash);
    }
}
