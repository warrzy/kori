<?php

declare(strict_types=1);

namespace App\Modules\Cash\Actions;

use App\Models\User;
use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Cash\Events\CashSessionValidated;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Support\Facades\DB;

final readonly class ValidateCashSession
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(CashSession $session, User $user, ?string $note = null): CashSession
    {
        $session = DB::transaction(function () use ($session, $user, $note): CashSession {
            /** @var CashSession $locked */
            $locked = CashSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->canTransitionTo(CashSessionStatus::Validated)) {
                throw BusinessRuleViolation::of('R-SES-09', 'session', 'Seule une session clôturée peut être validée.');
            }

            // R-SES-07 : séparation des tâches, sauf entreprise à membre unique.
            if ($locked->closed_by === $user->id && ! self::isSingleMemberCompany($locked->company_id)) {
                throw BusinessRuleViolation::of('R-SES-07', 'session', 'Vous ne pouvez pas valider une session que vous avez vous-même clôturée.');
            }

            $locked->fill([
                'status' => CashSessionStatus::Validated,
                'validated_by' => $user->id,
                'validated_at' => now(),
                'validation_note' => OpenCashSession::normalizeNote($note),
            ])->save();

            $this->audit->log('cash_session.validated', $locked, [
                'difference' => $locked->closing_difference,
            ]);

            return $locked;
        });

        CashSessionValidated::dispatch($session);

        return $session;
    }

    private static function isSingleMemberCompany(int $companyId): bool
    {
        return Membership::query()->where('company_id', $companyId)->where('is_active', true)->count() === 1;
    }
}
