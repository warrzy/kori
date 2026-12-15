<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Models;

use App\Modules\Core\Tenancy\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $uuid
 * @property string $question
 * @property string $answer
 * @property string|null $category
 * @property int $sort_order
 * @property bool $is_published
 */
class FaqItem extends Model
{
    use HasUuid;

    protected $fillable = ['question', 'answer', 'category', 'sort_order', 'is_published'];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    /** @param Builder<self> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * @return array<string, mixed>
     */
    public function toPresentation(): array
    {
        return [
            'uuid' => $this->uuid,
            'question' => $this->question,
            'answer' => $this->answer,
            'category' => $this->category,
            'sort_order' => $this->sort_order,
            'is_published' => $this->is_published,
        ];
    }
}
