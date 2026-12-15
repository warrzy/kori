<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Http\Presenters;

use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\CashMovements\Models\CashMovementAttachment;
use App\Modules\CashMovements\Models\MovementCategory;
use App\Modules\CashMovements\Models\Party;
use Illuminate\Support\Carbon;

final class MovementPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function movement(CashMovement $movement): array
    {
        return [
            'uuid' => $movement->uuid,
            'number' => $movement->number,
            'sequence' => $movement->sequence,
            'type' => $movement->type->value,
            'type_label' => $movement->type->label(),
            'payment_method' => $movement->payment_method->value,
            'payment_method_label' => $movement->payment_method->label(),
            'currency' => $movement->currency->value,
            'amount' => $movement->money(),
            'signed_amount' => $movement->signedAmount(),
            'label' => $movement->label,
            'note' => $movement->note,
            'status' => $movement->status->value,
            'status_label' => $movement->status->label(),
            'recorded_at' => self::date($movement->recorded_at),
            'register' => $movement->relationLoaded('register') ? [
                'uuid' => $movement->register->uuid,
                'code' => $movement->register->code,
                'name' => $movement->register->name,
            ] : null,
            'session' => $movement->relationLoaded('session') && $movement->session !== null ? [
                'uuid' => $movement->session->uuid,
                'reference' => $movement->session->relationLoaded('register')
                    ? $movement->session->reference()
                    : (string) $movement->session->sequence,
            ] : null,
            'category' => $movement->relationLoaded('category') && $movement->category !== null
                ? self::category($movement->category)
                : null,
            'party' => $movement->relationLoaded('party') && $movement->party !== null
                ? self::party($movement->party)
                : null,
            'recorded_by' => $movement->relationLoaded('recorder')
                ? ['id' => $movement->recorder->id, 'name' => $movement->recorder->name]
                : null,
            'reverses_uuid' => $movement->relationLoaded('reverses') ? $movement->reverses?->uuid : null,
            'attachments' => $movement->relationLoaded('attachments')
                ? $movement->attachments->map(fn (CashMovementAttachment $a) => self::attachment($a))->values()->all()
                : [],
            'is_posted' => $movement->isPosted(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function category(MovementCategory $category): array
    {
        return [
            'uuid' => $category->uuid,
            'code' => $category->code,
            'name' => $category->name,
            'direction' => $category->direction->value,
            'direction_label' => $category->direction->label(),
            'is_active' => $category->is_active,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function party(Party $party): array
    {
        return [
            'uuid' => $party->uuid,
            'type' => $party->type->value,
            'type_label' => $party->type->label(),
            'name' => $party->name,
            'reference' => $party->reference,
            'phone' => $party->phone,
            'email' => $party->email,
            'is_active' => $party->is_active,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function attachment(CashMovementAttachment $attachment): array
    {
        return [
            'uuid' => $attachment->uuid,
            'original_name' => $attachment->original_name,
            'mime' => $attachment->mime,
            'size' => $attachment->size,
        ];
    }

    private static function date(?Carbon $date): ?string
    {
        return $date?->toIso8601String();
    }
}
