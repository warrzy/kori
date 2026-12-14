<?php

declare(strict_types=1);

namespace App\Modules\Cash\Actions;

use App\Models\User;
use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Cash\Events\CashSessionOpened;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Cash\Services\CashCount;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final readonly class OpenCashSession
{
    public const int MIN_NOTE_LENGTH = 5;

    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array{amount?: int|null, denominations?: array<string, mixed>|null, note?: string|null, client_reference?: string|null}  $data
     */
    public function handle(CashRegister $register, User $user, array $data): CashSession
    {
        $clientReference = $data['client_reference'] ?? null;

        // R-SES-10 : idempotence (rejeu d'une requête, futur mode hors connexion).
        if ($clientReference !== null) {
            $existing = CashSession::query()->where('client_reference', $clientReference)->first();
            if ($existing !== null) {
                if ($existing->cash_register_id !== $register->id) {
                    throw BusinessRuleViolation::of('R-SES-10', 'client_reference', 'Cette référence est déjà utilisée par une autre caisse.');
                }

                return $existing;
            }
        }

        try {
            $session = DB::transaction(function () use ($register, $user, $data, $clientReference): CashSession {
                /** @var CashRegister $locked */
                $locked = CashRegister::query()->whereKey($register->id)->lockForUpdate()->firstOrFail();

                if (! $locked->is_active) {
                    throw BusinessRuleViolation::of('R-CAI-03', 'register', 'Cette caisse est désactivée : elle ne peut pas être ouverte.');
                }
                if ($locked->openSession()->exists()) {
                    throw BusinessRuleViolation::of('R-SES-01', 'register', 'Une session est déjà ouverte sur cette caisse.');
                }

                $count = CashCount::from($locked->currency, $data['amount'] ?? null, $data['denominations'] ?? null, 'amount');

                /** @var CashSession|null $previous */
                $previous = $locked->sessions()->orderByDesc('sequence')->first();
                $reference = $previous?->closing_counted_amount;
                $difference = $reference === null ? 0 : $count->total->amount - $reference;
                $note = self::normalizeNote($data['note'] ?? null);

                // R-SES-03 : un écart d'ouverture doit être justifié.
                if ($difference !== 0 && mb_strlen($note ?? '') < self::MIN_NOTE_LENGTH) {
                    throw BusinessRuleViolation::of('R-SES-03', 'note', 'Le fonds compté diffère du montant de la dernière clôture : justifiez l\'écart.');
                }

                $session = new CashSession([
                    'cash_register_id' => $locked->id,
                    'sequence' => ($previous->sequence ?? 0) + 1,
                    'status' => CashSessionStatus::Open,
                    'currency' => $locked->currency,
                    'client_reference' => $clientReference,
                    'opened_by' => $user->id,
                    'opened_at' => now(),
                    'opening_amount' => $count->total->amount,
                    'opening_denominations' => $count->denominations,
                    'opening_reference_amount' => $reference,
                    'opening_difference' => $difference,
                    'opening_note' => $note,
                ]);
                $session->save();
                $session->setRelation('register', $locked);

                $this->audit->log('cash_session.opened', $session, [
                    'register' => $locked->code,
                    'amount' => $count->total->amount,
                    'difference' => $difference,
                ]);

                return $session;
            });
        } catch (UniqueConstraintViolationException) {
            // Course perdue contre une ouverture concurrente : l'index unique partiel a tranché (R-SES-01).
            throw BusinessRuleViolation::of('R-SES-01', 'register', 'Une session est déjà ouverte sur cette caisse.');
        }

        CashSessionOpened::dispatch($session);

        return $session;
    }

    public static function normalizeNote(?string $note): ?string
    {
        $note = trim((string) $note);

        return $note === '' ? null : $note;
    }
}
