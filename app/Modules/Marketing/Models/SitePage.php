<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Models;

use App\Modules\Core\Tenancy\HasUuid;
use App\Modules\Marketing\Enums\PageStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Page du site commercial (CMS Super Admin). Donnée plateforme, hors tenancy.
 *
 * @property int $id
 * @property string $uuid
 * @property string $slug
 * @property string $title
 * @property PageStatus $status
 * @property string|null $excerpt
 * @property array<string, mixed>|null $body
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property string|null $og_image_path
 * @property Carbon|null $published_at
 */
class SitePage extends Model
{
    use HasUuid;

    protected $fillable = [
        'slug', 'title', 'status', 'excerpt', 'body',
        'seo_title', 'seo_description', 'og_image_path', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PageStatus::class,
            'body' => 'array',
            'published_at' => 'datetime',
        ];
    }

    /** @param Builder<self> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PageStatus::Published);
    }

    /**
     * @return array<string, mixed>
     */
    public function toPresentation(): array
    {
        return [
            'uuid' => $this->uuid,
            'slug' => $this->slug,
            'title' => $this->title,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'excerpt' => $this->excerpt,
            'body' => $this->body ?? [],
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'og_image_path' => $this->og_image_path,
            'published_at' => $this->published_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
