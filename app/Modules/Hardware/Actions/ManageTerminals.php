<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Actions;

use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Contracts\PlanGuard;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Hardware\Enums\ConnectionType;
use App\Modules\Hardware\Enums\PeripheralType;
use App\Modules\Hardware\Models\PosPeripheral;
use App\Modules\Hardware\Models\PosTerminal;
use App\Modules\Hardware\Models\PosTerminalEvent;
use App\Modules\Tenancy\Models\Company;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cycle de vie des terminaux (R-POS-01 à R-POS-03).
 */
final readonly class ManageTerminals
{
    public const int ACTIVATION_MINUTES = 30;

    public function __construct(private AuditLogger $audit, private CurrentCompany $current) {}

    /**
     * Crée un terminal en attente et renvoie le code d'activation (affiché une seule fois).
     *
     * @return array{terminal: PosTerminal, code: string}
     */
    public function create(string $name, ?CashRegister $register, User $actor): array
    {
        $company = $this->current->getOrFail();
        app(PlanGuard::class)->assertCanAdd($company, 'terminals', 'name');

        $code = self::newCode();
        $terminal = DB::transaction(function () use ($name, $register, $actor, $code): PosTerminal {
            $terminal = new PosTerminal(['name' => $name, 'cash_register_id' => $register?->id, 'status' => PosTerminal::STATUS_PENDING]);
            $terminal->forceFill(['activation_code_hash' => hash('sha256', $code), 'activation_expires_at' => now()->addMinutes(self::ACTIVATION_MINUTES)]);
            $terminal->save();

            // Périphériques virtuels par défaut : utilisables immédiatement en recette.
            foreach ([PeripheralType::Printer, PeripheralType::CashDrawer, PeripheralType::BarcodeScanner] as $type) {
                PosPeripheral::query()->create([
                    'pos_terminal_id' => $terminal->id,
                    'type' => $type,
                    'driver' => 'virtual',
                    'connection' => ConnectionType::Virtual,
                    'name' => $type->label().' (simulateur)',
                    'config' => $type === PeripheralType::Printer ? ['paper_width' => 80] : null,
                ]);
            }

            $this->event($terminal, 'created', $actor);
            $this->audit->log('pos.terminal_created', $terminal);

            return $terminal;
        });

        return ['terminal' => $terminal, 'code' => $code];
    }

    /** Nouveau code (terminal en attente, ou réappairage d'un terminal remplacé). */
    public function regenerateCode(PosTerminal $terminal, User $actor): string
    {
        if ($terminal->status === PosTerminal::STATUS_REVOKED) {
            throw BusinessRuleViolation::of('R-POS-03', 'terminal', 'Un terminal révoqué ne peut pas être réactivé : créez-en un nouveau.');
        }
        $code = self::newCode();
        $terminal->forceFill(['activation_code_hash' => hash('sha256', $code), 'activation_expires_at' => now()->addMinutes(self::ACTIVATION_MINUTES)])->save();
        $this->event($terminal, 'activation_code_regenerated', $actor);

        return $code;
    }

    /**
     * Appairage par code (API publique, R-POS-02) : un jeton de capacité « terminal » est délivré.
     *
     * @param  array{os?: string|null, app_version?: string|null, agent_version?: string|null, serial_number?: string|null}  $device
     * @return array{terminal: PosTerminal, token: string}
     */
    public function pair(string $code, array $device): array
    {
        /** @var PosTerminal|null $terminal */
        $terminal = PosTerminal::query()->withoutGlobalScopes()->where('activation_code_hash', hash('sha256', strtoupper(trim($code))))->first();
        if ($terminal === null || $terminal->status === PosTerminal::STATUS_REVOKED || $terminal->activation_expires_at?->isPast() !== false) {
            throw BusinessRuleViolation::of('R-POS-02', 'code', 'Code d\'activation invalide ou expiré.');
        }

        /** @var Company $company */
        $company = Company::query()->findOrFail($terminal->company_id);

        return $this->current->runAs($company, function () use ($terminal, $device): array {
            return DB::transaction(function () use ($terminal, $device): array {
                $terminal->tokens()->delete();
                $terminal->forceFill([
                    'status' => PosTerminal::STATUS_ACTIVE,
                    'activation_code_hash' => null, // code à usage unique
                    'activation_expires_at' => null,
                    'activated_at' => now(),
                    'last_seen_at' => now(),
                    'os' => $device['os'] ?? $terminal->os,
                    'app_version' => $device['app_version'] ?? $terminal->app_version,
                    'agent_version' => $device['agent_version'] ?? $terminal->agent_version,
                    'serial_number' => $device['serial_number'] ?? $terminal->serial_number,
                ])->save();
                $token = $terminal->createToken('terminal:'.$terminal->uuid, [PosTerminal::TOKEN_ABILITY]);
                $this->event($terminal, 'paired', null, $device);
                $this->audit->log('pos.terminal_paired', $terminal, [], null, null);

                return ['terminal' => $terminal, 'token' => $token->plainTextToken];
            });
        });
    }

    /**
     * Révocation (perte, vol, remplacement) : jeton supprimé immédiatement. Hors ligne, le terminal
     * le découvre à sa prochaine connexion ; ses transactions en attente restent synchronisables (R-POS-03).
     */
    public function revoke(PosTerminal $terminal, User $actor, string $reason): void
    {
        DB::transaction(function () use ($terminal, $actor, $reason): void {
            $terminal->tokens()->delete();
            $terminal->forceFill(['status' => PosTerminal::STATUS_REVOKED, 'revoked_at' => now(), 'activation_code_hash' => null])->save();
            $this->event($terminal, 'revoked', $actor, ['reason' => $reason]);
            $this->audit->log('pos.terminal_revoked', $terminal, ['reason' => $reason]);
        });
    }

    /**
     * Battement du terminal : versions et états des périphériques.
     *
     * @param  array<string, mixed>  $data
     */
    public function heartbeat(PosTerminal $terminal, array $data): void
    {
        $terminal->forceFill([
            'last_seen_at' => now(),
            'app_version' => $data['app_version'] ?? $terminal->app_version,
            'agent_version' => $data['agent_version'] ?? $terminal->agent_version,
        ])->save();

        foreach ((array) ($data['peripherals'] ?? []) as $status) {
            if (is_array($status) && isset($status['uuid'], $status['status'])) {
                $terminal->peripherals()->where('uuid', $status['uuid'])->update(['last_status' => mb_substr((string) $status['status'], 0, 20), 'last_status_at' => now()]);
                if ($status['status'] !== 'ok') {
                    $this->event($terminal, 'peripheral_error', null, ['peripheral' => $status['uuid'], 'status' => $status['status']]);
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    public function event(PosTerminal $terminal, string $type, ?User $user, ?array $payload = null): void
    {
        $event = new PosTerminalEvent(['pos_terminal_id' => $terminal->id, 'user_id' => $user?->id, 'type' => $type, 'payload' => $payload]);
        $event->setAttribute('company_id', $terminal->company_id);
        $event->save();
    }

    private static function newCode(): string
    {
        // 8 caractères sans ambiguïté (pas de 0/O, 1/I) ; saisissable sur un terminal tactile.
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';
        for ($i = 0; $i < 8; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $code;
    }
}
