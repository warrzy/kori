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
use App\Modules\Messaging\Notifications\SubscriptionIntentAckNotification;
use App\Modules\Messaging\Notifications\SubscriptionReminderNotification;
use App\Modules\Messaging\Services\AdminMailNotifier;
use App\Modules\Tenancy\Events\CompanyRegistered;
use App\Modules\Tenancy\Models\Company;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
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
        $this->adminMail->notify(new SubscriptionReminderNotification($intent));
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
     * Active l'offre : crée l'entreprise si besoin, attribue le plan, notifie.
     */
    public function activate(SubscriptionIntent $intent, ?string $note = null): SubscriptionIntent
    {
        if (! in_array($intent->status, ['validated', 'acknowledged', 'submitted'], true)) {
            throw new InvalidArgumentException('Activation impossible pour le statut '.$intent->status.'.');
        }
        if (! is_string($intent->email) || ! filter_var($intent->email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('E-mail prospect manquant.');
        }

        $planCode = $intent->plan_code;
        $plan = is_string($planCode) && $planCode !== ''
            ? Plan::query()->where('code', $planCode)->where('is_active', true)->first()
            : null;
        if ($plan === null) {
            throw new InvalidArgumentException('Offre introuvable pour l\'activation.');
        }

        $cycle = $intent->billing_cycle === 'yearly' ? BillingCycle::Yearly : BillingCycle::Monthly;

        return DB::transaction(function () use ($intent, $plan, $cycle, $note): SubscriptionIntent {
            $email = mb_strtolower((string) $intent->email);
            $user = User::query()->where('email', $email)->first();
            $company = null;

            if ($user !== null && $user->current_company_id) {
                $company = Company::query()->find($user->current_company_id);
            }

            if ($company === null) {
                $data = is_array($intent->data) ? $intent->data : [];
                $countryCode = is_string($data['country'] ?? null) ? $data['country'] : 'CI';
                $country = OhadaCountry::tryFrom($countryCode) ?? OhadaCountry::CI;
                $name = is_string($data['name'] ?? null) && $data['name'] !== ''
                    ? $data['name']
                    : (string) ($intent->company_name ?? 'Responsable');

                $company = Company::query()->create([
                    'name' => (string) ($intent->company_name ?? 'Entreprise'),
                    'country' => $country,
                    'currency' => $country->defaultCurrency(),
                    'timezone' => $country->timezone(),
                ]);

                if ($user === null) {
                    $password = Str::password(20);
                    $user = User::query()->create([
                        'name' => $name,
                        'email' => $email,
                        'password' => $password,
                        'current_company_id' => $company->id,
                    ]);
                } else {
                    $user->forceFill(['current_company_id' => $company->id])->save();
                }

                Membership::query()->firstOrCreate(
                    ['company_id' => $company->id, 'user_id' => $user->id],
                    ['role' => Role::Owner, 'is_active' => true],
                );

                CompanyRegistered::dispatch($company, $user);
            }

            $this->subscriptions->assign($company, $plan, $cycle);

            $intent->forceFill([
                'status' => 'activated',
                'activated_at' => now(),
                'company_id' => $company->id,
                'admin_note' => $note ?? $intent->admin_note,
            ])->save();

            return $intent->refresh();
        });
    }
}
