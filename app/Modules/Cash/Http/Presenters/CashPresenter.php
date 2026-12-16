<?php

declare(strict_types=1);

namespace App\Modules\Cash\Http\Presenters;

use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Support\Money;
use Illuminate\Support\Carbon;

/**
 * Transforme les modèles en tableaux sérialisables pour Inertia.
 * Les types TypeScript correspondants sont dans resources/js/types/cash.ts.
 */
final class CashPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function register(CashRegister $register, ?User $viewer = null): array
    {
        $open = $register->relationLoaded('openSession') ? $register->openSession : null;

        return [
            'uuid' => $register->uuid,
            'code' => $register->code,
            'name' => $register->name,
            'description' => $register->description,
            'account_code' => $register->account_code,
            'currency' => $register->currency->value,
            'cash_ceiling' => $register->cash_ceiling,
            'cash_alert_threshold' => $register->cash_alert_threshold,
            'is_active' => $register->is_active,
            'open_session' => $open !== null ? [
                'uuid' => $open->uuid,
                'sequence' => $open->sequence,
                'opened_at' => self::date($open->opened_at),
                'opened_by' => $open->relationLoaded('opener') ? $open->opener->name : null,
                'opening_amount' => Money::of($open->opening_amount, $open->currency),
            ] : null,
            'cashiers' => $register->relationLoaded('cashiers')
                ? $register->cashiers->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email])->values()->all()
                : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function session(CashSession $session): array
    {
        return [
            'uuid' => $session->uuid,
            'reference' => $session->relationLoaded('register') ? $session->reference() : (string) $session->sequence,
            'sequence' => $session->sequence,
            'status' => $session->status->value,
            'status_label' => $session->status->label(),
            'currency' => $session->currency->value,
            'register' => $session->relationLoaded('register') ? [
                'uuid' => $session->register->uuid,
                'code' => $session->register->code,
                'name' => $session->register->name,
            ] : null,
            'opened_at' => self::date($session->opened_at),
            'opened_by' => self::user($session, 'opener'),
            'opening_amount' => $session->money($session->opening_amount),
            'opening_denominations' => $session->opening_denominations,
            'opening_reference_amount' => $session->money($session->opening_reference_amount),
            'opening_difference' => $session->money($session->opening_difference),
            'opening_note' => $session->opening_note,
            'closed_at' => self::date($session->closed_at),
            'closed_by' => self::user($session, 'closer'),
            'closing_expected_amount' => $session->money($session->closing_expected_amount),
            'closing_counted_amount' => $session->money($session->closing_counted_amount),
            'closing_denominations' => $session->closing_denominations,
            'closing_difference' => $session->money($session->closing_difference),
            'closing_note' => $session->closing_note,
            'validated_at' => self::date($session->validated_at),
            'validated_by' => self::user($session, 'validator'),
            'validation_note' => $session->validation_note,
        ];
    }

    /**
     * @return array{id: int, name: string}|null
     */
    private static function user(CashSession $session, string $relation): ?array
    {
        if (! $session->relationLoaded($relation)) {
            return null;
        }
        $user = $session->getRelation($relation);

        return $user instanceof User ? ['id' => $user->id, 'name' => $user->name] : null;
    }

    private static function date(?Carbon $date): ?string
    {
        return $date?->toIso8601String();
    }
}
