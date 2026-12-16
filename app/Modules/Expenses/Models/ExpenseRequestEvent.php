<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Models;

use App\Models\User;
use App\Modules\Core\Tenancy\BelongsToCompany;
use App\Modules\Core\Tenancy\HasUuid;
use App\Modules\Expenses\Enums\ExpenseRequestEventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $uuid
 * @property int $company_id
 * @property int $expense_request_id
 * @property ExpenseRequestEventType $event_type
 * @property int|null $user_id
 * @property string|null $comment
 * @property array<string, mixed>|null $meta
 * @property Carbon $created_at
 */
class ExpenseRequestEvent extends Model
{
    use BelongsToCompany;
    use HasUuid;

    public const ?string UPDATED_AT = null;

    protected $guarded = ['id', 'uuid', 'company_id'];

    protected function casts(): array
    {
        return [
            'event_type' => ExpenseRequestEventType::class,
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ExpenseRequest, $this>
     */
    public function expenseRequest(): BelongsTo
    {
        return $this->belongsTo(ExpenseRequest::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
