<?php

declare(strict_types=1);

namespace App\Modules\Cash\Actions;

use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Contracts\PlanGuard;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Support\Facades\DB;

/**
 * Création, modification, (dés)activation et affectations des caisses (R-CAI-*).
 */
final readonly class SaveCashRegister
{
    public function __construct(
        private AuditLogger $audit,
        private CurrentCompany $currentCompany,
    ) {}

    /**
     * @param  array{code: string, name: string, description?: string|null, account_code?: string|null, cash_ceiling?: int|null, cash_alert_threshold?: int|null, cashier_ids?: list<int>}  $data
     */
    public function create(array $data): CashRegister
    {
        app(PlanGuard::class)->assertCanAdd($this->currentCompany->getOrFail(), 'registers', 'code'); // R-ABO-03

        return DB::transaction(function () use ($data): CashRegister {
            $register = new CashRegister([
                'code' => $data['code'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'account_code' => $data['account_code'] ?? CashRegister::DEFAULT_ACCOUNT,
                'currency' => $this->currentCompany->getOrFail()->currency,
                'cash_ceiling' => $data['cash_ceiling'] ?? null,
                'cash_alert_threshold' => $data['cash_alert_threshold'] ?? null,
                'is_active' => true,
            ]);
            $register->save();

            $this->audit->log('cash_register.created', $register, ['code' => $register->code]);

            if (isset($data['cashier_ids'])) {
                $this->syncCashiers($register, $data['cashier_ids']);
            }

            return $register;
        });
    }

    /**
     * @param  array{code: string, name: string, description?: string|null, account_code?: string|null, cash_ceiling?: int|null, cash_alert_threshold?: int|null, cashier_ids?: list<int>}  $data
     */
    public function update(CashRegister $register, array $data): CashRegister
    {
        return DB::transaction(function () use ($register, $data): CashRegister {
            $fill = [
                'code' => $data['code'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'account_code' => $data['account_code'] ?? $register->account_code,
            ];
            // Clés omises = conserver ; null explicite = effacer le plafond/seuil.
            if (array_key_exists('cash_ceiling', $data)) {
                $fill['cash_ceiling'] = $data['cash_ceiling'];
            }
            if (array_key_exists('cash_alert_threshold', $data)) {
                $fill['cash_alert_threshold'] = $data['cash_alert_threshold'];
            }
            $register->fill($fill);
            $changes = $register->getDirty();
            $register->save();

            if ($changes !== []) {
                $this->audit->log('cash_register.updated', $register, ['changes' => $changes]);
            }

            if (isset($data['cashier_ids'])) {
                $this->syncCashiers($register, $data['cashier_ids']);
            }

            return $register;
        });
    }

    public function setActive(CashRegister $register, bool $active): CashRegister
    {
        // R-CAI-04
        if (! $active && $register->openSession()->exists()) {
            throw BusinessRuleViolation::of('R-CAI-04', 'register', 'Clôturez la session en cours avant de désactiver cette caisse.');
        }

        if ($active && ! $register->is_active) {
            app(PlanGuard::class)->assertCanAdd($this->currentCompany->getOrFail(), 'registers', 'register'); // R-ABO-03
        }

        if ($register->is_active !== $active) {
            $register->is_active = $active;
            $register->save();
            $this->audit->log($active ? 'cash_register.activated' : 'cash_register.deactivated', $register);
        }

        return $register;
    }

    /**
     * R-CAI-05 : seuls des membres actifs de l'entreprise peuvent être affectés.
     *
     * @param  list<int>  $userIds
     */
    public function syncCashiers(CashRegister $register, array $userIds): void
    {
        $userIds = array_values(array_unique(array_map(intval(...), $userIds)));

        $validIds = Membership::query()
            ->where('company_id', $register->company_id)
            ->where('is_active', true)
            ->whereIn('user_id', $userIds)
            ->pluck('user_id')
            ->all();

        if (count($validIds) !== count($userIds)) {
            throw BusinessRuleViolation::of('R-CAI-05', 'cashier_ids', 'Seuls les membres actifs de l\'entreprise peuvent être affectés à une caisse.');
        }

        $pivot = array_fill_keys($validIds, ['company_id' => $register->company_id]);
        $result = $register->cashiers()->sync($pivot);

        if ($result['attached'] !== [] || $result['detached'] !== []) {
            $emails = fn (array $ids): array => User::query()->whereIn('id', $ids)->pluck('email')->all();
            $this->audit->log('cash_register.cashiers_changed', $register, [
                'attached' => $emails($result['attached']),
                'detached' => $emails($result['detached']),
            ]);
        }
    }
}
