<?php

declare(strict_types=1);

namespace App\Modules\Cash\Actions;

use App\Models\User;
use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Cash\Events\CashSessionClosed;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Cash\Services\CashBalanceCalculator;
use App\Modules\Cash\Services\CashCount;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use Illuminate\Support\Facades\DB;

final readonly class CloseCashSession
{
    public function __construct(
        private AuditLogger $audit,
        private CashBalanceCalculator $calculator,
    ) {}

    /**
     * @param  array{amount?: int|null, denominations?: array<string, mixed>|null, note?: string|null}  $data
     */
    public function handle(CashSession $session, User $user, array $data): CashSession
    {
        $session = DB::transaction(function () use ($session, $user, $data): CashSession {
            /** @var CashSession $locked */
            $locked = CashSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();

            // R-SES-09
            if (! $locked->status->canTransitionTo(CashSessionStatus::Closed)) {
                throw BusinessRuleViolation::of('R-SES-09', 'session', 'Seule une session ouverte peut être clôturée.');
            }

            $count = CashCount::from($locked->currency, $data['amount'] ?? null, $data['denominations'] ?? null, 'amount');
            $expected = $this->calculator->expected($locked); // R-SES-04 / R-CLO-01
            $difference = $count->total->minus($expected);    // R-SES-05 / R-CLO-03
            $note = OpenCashSession::normalizeNote($data['note'] ?? null);

            if (! $difference->isZero() && mb_strlen($note ?? '') < OpenCashSession::MIN_NOTE_LENGTH) {
                throw BusinessRuleViolation::of('R-SES-05', 'note', 'Le montant compté diffère du solde théorique ('.$expected->format().') : justifiez l\'écart.');
            }

            $locked->fill([
                'status' => CashSessionStatus::Closed,
                'closed_by' => $user->id,
                'closed_at' => now(),
                'closing_expected_amount' => $expected->amount,
                'closing_counted_amount' => $count->total->amount,
                'closing_denominations' => $count->denominations,
                'closing_difference' => $difference->amount,
                'closing_note' => $note,
            ])->save();

            $this->audit->log('cash_session.closed', $locked, [
                'expected' => $expected->amount,
                'counted' => $count->total->amount,
                'difference' => $difference->amount,
            ]);

            return $locked;
        });

        CashSessionClosed::dispatch($session);

        return $session;
    }
}
