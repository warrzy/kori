<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Actions;

use App\Models\User;
use App\Modules\Billing\Enums\BillingCycle;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Services\SubscriptionManager;
use App\Modules\Core\Authorization\Role;
use App\Modules\Core\Enums\OhadaCountry;
use App\Modules\Marketing\Models\SubscriptionIntent;
use App\Modules\Messaging\Notifications\CompanyRegisteredAdminNotification;
use App\Modules\Messaging\Notifications\SubscriptionIntentAckNotification;
use App\Modules\Messaging\Notifications\SubscriptionReminderNotification;
use App\Modules\Messaging\Services\AdminMailNotifier;
use App\Modules\Tenancy\Models\Company;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Parcours CRM : soumission → accusé → validation manuelle → activation (R-MKT-06, R-MSG-08).
 */
final class ManageSubscriptionIntent
{
    public function __construct(
        private readonly AdminMailNotifier $adminMail,
        private readonly SubscriptionManager $subscriptions,
    ) {}

    public function sendAck(SubscriptionIntent $intent): void
    {
        if ($intent->status !== 'submitted' && $intent->status !== 'acknowledged') {
            throw new InvalidArgumentException('Accusé réservé aux demandes soumises.');
        }
        if (! is_string($intent->email) || ! filter_var($intent->email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('E-mail prospect manquant.');
        }

        Notification::route('mail', mb_strtolower($intent->email))
            ->notify(new SubscriptionIntentAckNotification($intent));

        if ($intent->status === 'submitted') {
            $intent->forceFill([
                'status' => 'acknowledged',
                'acknowledged_at' => now(),
            ])->save();
        }
    }

    public function remind(SubscriptionIntent $intent): void
    {
        if (! in_array($intent->status, ['submitted', 'acknowledged', 'validated'], true)) {
            throw new InvalidArgumentException('Relance impossible pour ce statut.');
        }
        if (! $this->adminMail->notify(new SubscriptionReminderNotification($intent))) {
            throw new InvalidArgumentException(
                'Aucun destinataire commercial configuré pour la relance (réglages messagerie).',
            );
        }
    }

    public function validate(SubscriptionIntent $intent, ?string $note = null): SubscriptionIntent
    {
        if (! in_array($intent->status, ['submitted', 'acknowledged'], true)) {
            throw new InvalidArgumentException('Seule une demande soumise ou accusée peut être validée.');
        }

        $intent->forceFill([
            'status' => 'validated',
            'validated_at' => now(),
            'admin_note' => $note,
        ])->save();

        return $intent->refresh();
    }

    public function reject(SubscriptionIntent $intent, ?string $note = null): SubscriptionIntent
    {
        if (in_array($intent->status, ['activated', 'rejected'], true)) {
            throw new InvalidArgumentException('Cette demande est déjà finalisée.');
        }

        $intent->forceFill([
            'status' => 'rejected',
            'rejected_at' => now(),
            'admin_note' => $note,
        ])->save();

        return $intent->refresh();
    }

    /**
     * Active l'offre : crée une nouvelle entreprise + compte, envoie un lien de mot de passe.
     * Ne réutilise jamais une entreprise existante à partir de l'e-mail (risque multi-tenant).
     */
    public function activate(SubscriptionIntent $intent, ?string $note = null): SubscriptionIntent
    {
        $planCode = $intent->plan_code;
        $plan = is_string($planCode) && $planCode !== ''
            ? Plan::query()->where('code', $planCode)->where('is_active', true)->first()
            : null;
        if ($plan === null) {
            throw new InvalidArgumentException('Offre introuvable pour l\'activation.');
        }

        $cycle = $intent->billing_cycle === 'yearly' ? BillingCycle::Yearly : BillingCycle::Monthly;

        $activated = DB::transaction(function () use ($intent, $plan, $cycle, $note): array {
            /** @var SubscriptionIntent $locked */
            $locked = SubscriptionIntent::query()->whereKey($intent->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, ['validated', 'acknowledged', 'submitted'], true)) {
                throw new InvalidArgumentException('Activation impossible pour le statut '.$locked->status.'.');
            }
            if (! is_string($locked->email) || ! filter_var($locked->email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('E-mail prospect manquant.');
            }

            $email = mb_strtolower($locked->email);
            if (User::query()->where('email', $email)->exists()) {
                throw new InvalidArgumentException(
                    'Un compte existe déjà pour cet e-mail. Attribuez l\'offre via Super Admin → Entreprises, sans écraser un locataire existant.',
                );
            }

            $data = is_array($locked->data) ? $locked->data : [];
            $countryCode = is_string($data['country'] ?? null) ? $data['country'] : 'CI';
            $country = OhadaCountry::tryFrom($countryCode) ?? OhadaCountry::CI;
            $ownerName = is_string($data['name'] ?? null) && $data['name'] !== ''
                ? $data['name']
                : (string) ($locked->company_name ?? 'Responsable');

            $company = Company::query()->create([
                'name' => (string) ($locked->company_name ?? 'Entreprise'),
                'country' => $country,
                'currency' => $country->defaultCurrency(),
                'timezone' => $country->timezone(),
            ]);

            // Mot de passe aléatoire jeté : le propriétaire choisit le sien via le lien de réinitialisation.
            $user = User::query()->create([
                'name' => $ownerName,
                'email' => $email,
                'password' => Str::password(32),
                'current_company_id' => $company->id,
            ]);

            Membership::query()->create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'role' => Role::Owner,
                'is_active' => true,
            ]);

            $this->subscriptions->assign($company, $plan, $cycle);

            $locked->forceFill([
                'status' => 'activated',
                'activated_at' => now(),
                'company_id' => $company->id,
                'admin_note' => $note ?? $locked->admin_note,
            ])->save();

            return ['intent' => $locked->refresh(), 'company' => $company, 'user' => $user, 'email' => $email];
        });

        // Hors transaction : e-mails (alerte équipe + choix du mot de passe).
        $this->adminMail->notify(new CompanyRegisteredAdminNotification($activated['company'], $activated['user']));
        Password::sendResetLink(['email' => $activated['email']]);

        return $activated['intent'];
    }
}
