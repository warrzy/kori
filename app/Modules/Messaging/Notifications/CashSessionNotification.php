<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Notifications;

use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Support\Money;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Tenancy\Models\Company;

/**
 * Notifications de caisse (ouverture, clôture, écart, demande de validation, validation).
 * Une seule classe, paramétrée par le type : contenu cohérent, dédoublonnage par session.
 */
final class CashSessionNotification extends KoriNotification
{
    public const string OPENED = 'cash.session_opened';

    public const string CLOSED = 'cash.session_closed';

    public const string DIFFERENCE = 'cash.difference';

    public const string VALIDATION_REQUESTED = 'cash.validation_requested';

    public const string VALIDATED = 'cash.session_validated';

    public function __construct(
        public readonly string $kind,
        public readonly CashSession $session,
    ) {}

    /** Session rechargée dans le contexte de son entreprise (le worker n'a pas d'entreprise active). */
    private ?CashSession $fresh = null;

    public function type(): string
    {
        return $this->kind;
    }

    private function fresh(): CashSession
    {
        if ($this->fresh === null) {
            /** @var Company $company */
            $company = Company::query()->findOrFail($this->session->company_id);
            $this->fresh = app(CurrentCompany::class)->runAs($company, fn (): CashSession => CashSession::query()
                ->with(['register', 'opener', 'closer', 'validator', 'company'])
                ->findOrFail($this->session->id));
        }

        return $this->fresh;
    }

    public function companyId(): int
    {
        return $this->session->company_id;
    }

    protected function dedupBase(): string
    {
        return $this->session->uuid;
    }

    protected function subject(): string
    {
        $ref = $this->fresh()->reference();

        return match ($this->kind) {
            self::OPENED => 'Caisse ouverte : '.$ref,
            self::CLOSED => 'Caisse clôturée : '.$ref,
            self::DIFFERENCE => 'Écart de caisse : '.$ref,
            self::VALIDATION_REQUESTED => 'Clôture à valider : '.$ref,
            default => 'Clôture validée : '.$ref,
        };
    }

    protected function content(object $notifiable): array
    {
        $s = $this->fresh();
        $difference = Money::of((int) $s->closing_difference, $s->currency);

        return match ($this->kind) {
            self::OPENED => [
                'title' => 'Ouverture de caisse',
                'intro' => [$s->opener->name.' a ouvert la caisse '.$s->register->name.'.'],
                'rows' => CashSessionMailData::rows($s),
                'action' => ['label' => 'Voir la session', 'url' => CashSessionMailData::url($s)],
            ],
            self::CLOSED => [
                'title' => 'Clôture de caisse',
                'intro' => [($s->closer->name ?? '—').' a clôturé la caisse '.$s->register->name.'.'],
                'rows' => CashSessionMailData::rows($s, true),
                'action' => ['label' => 'Voir la session', 'url' => CashSessionMailData::url($s)],
            ],
            self::DIFFERENCE => [
                'title' => 'Écart de caisse constaté',
                'intro' => ['Un écart de '.$difference->format().' a été constaté à la clôture de '.$s->register->name.'.', 'Une justification a été saisie ; elle est consultable dans KORI CAISSE.'],
                'rows' => CashSessionMailData::rows($s, true),
                'action' => ['label' => 'Examiner la session', 'url' => CashSessionMailData::url($s)],
                'tone' => 'warning',
            ],
            self::VALIDATION_REQUESTED => [
                'title' => 'Clôture à valider',
                'intro' => ['La session '.$s->reference().' est clôturée et attend votre validation.'],
                'rows' => CashSessionMailData::rows($s, true),
                'action' => ['label' => 'Valider la clôture', 'url' => CashSessionMailData::url($s)],
            ],
            default => [
                'title' => 'Clôture validée',
                'intro' => ['La session '.$s->reference().' a été validée par '.($s->validator->name ?? '—').'. Elle est désormais verrouillée.'],
                'rows' => CashSessionMailData::rows($s, true),
                'action' => ['label' => 'Voir la session', 'url' => CashSessionMailData::url($s)],
                'tone' => 'success',
            ],
        };
    }
}
