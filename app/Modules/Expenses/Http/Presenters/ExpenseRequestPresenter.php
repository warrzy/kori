<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Http\Presenters;

use App\Modules\Core\Support\Money;
use App\Modules\Expenses\Models\Document;
use App\Modules\Expenses\Models\ExpenseRequest;
use App\Modules\Expenses\Models\ExpenseRequestEvent;

final class ExpenseRequestPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(ExpenseRequest $request): array
    {
        return [
            'uuid' => $request->uuid,
            'reference' => $request->reference,
            'status' => $request->status->value,
            'status_label' => $request->status->label(),
            'label' => $request->label,
            'amount' => self::money($request->money()),
            'submitted_at' => $request->submitted_at?->toIso8601String(),
            'requester' => $request->relationLoaded('requester') && $request->requester
                ? ['name' => $request->requester->name]
                : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(ExpenseRequest $request): array
    {
        return [
            ...self::summary($request),
            'description' => $request->description,
            'rejection_reason' => $request->rejection_reason,
            'submitted_at' => $request->submitted_at?->toIso8601String(),
            'first_approved_at' => $request->first_approved_at?->toIso8601String(),
            'second_approved_at' => $request->second_approved_at?->toIso8601String(),
            'rejected_at' => $request->rejected_at?->toIso8601String(),
            'executed_at' => $request->executed_at?->toIso8601String(),
            'requester' => $request->requester ? ['name' => $request->requester->name] : null,
            'documents' => $request->documents->map(fn (Document $d) => self::document($d))->values()->all(),
            'history' => $request->events->map(fn (ExpenseRequestEvent $e) => self::event($e))->values()->all(),
            'movement_uuid' => $request->movement?->uuid,
            'register_uuid' => $request->register?->uuid,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function document(Document $document): array
    {
        return [
            'uuid' => $document->uuid,
            'original_name' => $document->original_name,
            'mime' => $document->mime,
            'size' => $document->size,
            'content_hash' => $document->content_hash,
            'uploaded_at' => $document->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function event(ExpenseRequestEvent $event): array
    {
        return [
            'uuid' => $event->uuid,
            'type' => $event->event_type->value,
            'label' => match ($event->event_type->value) {
                'created' => 'Création',
                'document_added' => 'Justificatif ajouté',
                'submitted' => 'Soumission',
                'approved' => 'Validation',
                'rejected' => 'Refus',
                'executed' => 'Décaissement',
                default => 'Commentaire',
            },
            'comment' => $event->comment,
            'meta' => $event->meta,
            'user_name' => $event->user?->name,
            'at' => $event->created_at->toIso8601String(),
        ];
    }

    /**
     * @return array{amount: int, currency: string, formatted: string}
     */
    private static function money(Money $money): array
    {
        return [
            'amount' => $money->amount,
            'currency' => $money->currency->value,
            'formatted' => $money->format(),
        ];
    }
}
