<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Actions;

use App\Models\User;
use App\Modules\Expenses\Enums\ExpenseRequestEventType;
use App\Modules\Expenses\Models\ExpenseRequest;
use App\Modules\Expenses\Models\ExpenseRequestEvent;

final class RecordExpenseRequestEvent
{
    /**
     * @param  array<string, mixed>|null  $meta
     */
    public function handle(
        ExpenseRequest $request,
        ExpenseRequestEventType $type,
        ?User $user = null,
        ?string $comment = null,
        ?array $meta = null,
    ): ExpenseRequestEvent {
        $event = new ExpenseRequestEvent([
            'expense_request_id' => $request->id,
            'event_type' => $type,
            'user_id' => $user?->id,
            'comment' => $comment,
            'meta' => $meta,
        ]);
        $event->save();

        return $event;
    }
}
