<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Actions;

use App\Models\User;
use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\CashMovements\Enums\MovementStatus;
use App\Modules\CashMovements\Enums\MovementType;
use App\Modules\CashMovements\Enums\PaymentMethod;
use App\Modules\CashMovements\Events\CashMovementRecorded;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\CashMovements\Models\CashMovementAttachment;
use App\Modules\CashMovements\Models\MovementCategory;
use App\Modules\CashMovements\Models\Party;
use App\Modules\CashMovements\Services\CashSessionBalanceGuard;
use App\Modules\CashMovements\Services\MovementNumberGenerator;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use App\Modules\Core\Support\Money;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final readonly class RecordCashMovement
{
    public function __construct(
        private AuditLogger $audit,
        private MovementNumberGenerator $numbers,
        private CashSessionBalanceGuard $balanceGuard,
    ) {}

    /**
     * @param  array{
     *   type: string,
     *   payment_method: string,
     *   amount: int,
     *   label: string,
     *   note?: string|null,
     *   category_uuid?: string|null,
     *   party_uuid?: string|null,
     *   client_reference?: string|null,
     *   attachment?: UploadedFile|null
     * }  $data
     */
    public function handle(CashRegister $register, User $user, array $data): CashMovement
    {
        $clientReference = $data['client_reference'] ?? null;
        if ($clientReference !== null) {
            $existing = $this->findByClientReference($clientReference, $register);
            if ($existing !== null) {
                return $existing;
            }
        }

        try {
            $movement = DB::transaction(function () use ($register, $user, $data, $clientReference): CashMovement {
                /** @var CashRegister $locked */
                $locked = CashRegister::query()->whereKey($register->id)->lockForUpdate()->firstOrFail();

                // R-CAI-03 — caisse inactive : aucun mouvement (espèces, MM, banque).
                if (! $locked->is_active) {
                    throw BusinessRuleViolation::of('R-CAI-03', 'register', 'Cette caisse est désactivée.');
                }

                $type = MovementType::from($data['type']);
                $method = PaymentMethod::from($data['payment_method']);
                $amount = Money::of((int) $data['amount'], $locked->currency);

                if ($amount->amount <= 0) {
                    throw BusinessRuleViolation::of('R-GEN-03', 'amount', 'Le montant doit être strictement positif.');
                }
                if ($amount->amount > Money::MAX_AMOUNT) {
                    throw BusinessRuleViolation::of('R-GEN-03', 'amount', 'Le montant dépasse la limite autorisée.');
                }

                $session = null;
                if ($method->affectsCashSessionBalance()) {
                    // R-MOV-01 — espèces uniquement dans une session ouverte.
                    $session = $locked->openSession()->lockForUpdate()->first();
                    if ($session === null) {
                        throw BusinessRuleViolation::of('R-MOV-01', 'session', 'Aucune session ouverte : impossible d\'enregistrer un mouvement espèces.');
                    }
                    if ($session->status !== CashSessionStatus::Open) {
                        throw BusinessRuleViolation::of('R-MOV-01', 'session', 'La session n\'est plus ouverte.');
                    }
                    // R-SES-08 / R-MOV-06 — session validée immuable (déjà fermée ici).
                    $this->balanceGuard->assertAllowed($session, $locked, $type, $method, $amount);
                } else {
                    // Mobile Money / banque : journalisés, session ouverte facultative si présente.
                    $session = $locked->openSession()->first();
                }

                $category = $this->resolveCategory($data['category_uuid'] ?? null, $type);
                $party = $this->resolveParty($data['party_uuid'] ?? null);

                $ids = $this->numbers->next($locked, $type);
                $label = trim($data['label']);
                if ($label === '') {
                    throw BusinessRuleViolation::of('R-MOV-02', 'label', 'Le libellé est obligatoire.');
                }

                $movement = new CashMovement([
                    'cash_register_id' => $locked->id,
                    'cash_session_id' => $session?->id,
                    'sequence' => $ids['sequence'],
                    'number' => $ids['number'],
                    'type' => $type,
                    'payment_method' => $method,
                    'currency' => $locked->currency,
                    'amount' => $amount->amount,
                    'label' => mb_substr($label, 0, 200),
                    'note' => self::normalizeNote($data['note'] ?? null),
                    'status' => MovementStatus::Posted,
                    'category_id' => $category?->id,
                    'party_id' => $party?->id,
                    'recorded_by' => $user->id,
                    'recorded_at' => now(),
                    'client_reference' => $clientReference,
                ]);
                $movement->save();
                $movement->setRelation('register', $locked);
                if ($session instanceof CashSession) {
                    $movement->setRelation('session', $session);
                }

                $attachment = $data['attachment'] ?? null;
                if ($attachment instanceof UploadedFile) {
                    $this->storeAttachment($movement, $attachment, $user);
                }

                $this->audit->log('cash_movement.recorded', $movement, [
                    'number' => $movement->number,
                    'type' => $type->value,
                    'payment_method' => $method->value,
                    'amount' => $amount->amount,
                    'register' => $locked->code,
                    'session' => $session?->uuid,
                ]);

                return $movement;
            });
        } catch (UniqueConstraintViolationException $e) {
            // Course concurrente sur client_reference : renvoyer l'existant (idempotence).
            if ($clientReference !== null) {
                $existing = $this->findByClientReference($clientReference, $register);
                if ($existing !== null) {
                    return $existing;
                }
            }

            throw $e;
        }

        CashMovementRecorded::dispatch($movement);

        return $movement;
    }

    private function findByClientReference(string $clientReference, CashRegister $register): ?CashMovement
    {
        $existing = CashMovement::query()->where('client_reference', $clientReference)->first();
        if ($existing === null) {
            return null;
        }
        if ($existing->cash_register_id !== $register->id) {
            throw BusinessRuleViolation::of('R-MOV-01', 'client_reference', 'Cette référence est déjà utilisée sur une autre caisse.');
        }

        return $existing;
    }

    private function resolveCategory(?string $uuid, MovementType $type): ?MovementCategory
    {
        if ($uuid === null || $uuid === '') {
            return null;
        }

        $category = MovementCategory::query()->where('uuid', $uuid)->first();
        if ($category === null) {
            throw BusinessRuleViolation::of('R-MOV-07', 'category_uuid', 'Catégorie introuvable.');
        }
        if (! $category->is_active) {
            throw BusinessRuleViolation::of('R-MOV-07', 'category_uuid', 'Cette catégorie est désactivée.');
        }
        if (! $category->direction->allows($type)) {
            throw BusinessRuleViolation::of('R-MOV-07', 'category_uuid', 'Cette catégorie n\'est pas autorisée pour ce type de mouvement.');
        }

        return $category;
    }

    private function resolveParty(?string $uuid): ?Party
    {
        if ($uuid === null || $uuid === '') {
            return null;
        }

        $party = Party::query()->where('uuid', $uuid)->first();
        if ($party === null) {
            throw BusinessRuleViolation::of('R-MOV-08', 'party_uuid', 'Tiers introuvable.');
        }
        if (! $party->is_active) {
            throw BusinessRuleViolation::of('R-MOV-08', 'party_uuid', 'Ce tiers est désactivé.');
        }

        return $party;
    }

    private function storeAttachment(CashMovement $movement, UploadedFile $file, User $user): void
    {
        // R-MOV-09 — justificatif (PDF/image, 5 Mo max contrôlé dans le FormRequest).
        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $path = sprintf(
            'companies/%d/movements/%s/%s.%s',
            $movement->company_id,
            $movement->uuid,
            (string) Str::uuid7(),
            $ext,
        );
        Storage::disk('local')->putFileAs(dirname($path), $file, basename($path));

        $attachment = new CashMovementAttachment([
            'cash_movement_id' => $movement->id,
            'disk' => 'local',
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime' => (string) $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
            'uploaded_by' => $user->id,
        ]);
        $attachment->save();
    }

    public static function normalizeNote(?string $note): ?string
    {
        $note = trim((string) $note);

        return $note === '' ? null : $note;
    }
}
