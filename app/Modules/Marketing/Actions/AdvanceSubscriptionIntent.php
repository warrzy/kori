<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Actions;

use App\Modules\Billing\Models\Plan;
use App\Modules\Marketing\Models\SiteSetting;
use App\Modules\Marketing\Models\SubscriptionIntent;
use App\Modules\Marketing\Notifications\SubscriptionIntentSubmittedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;

/**
 * Parcours souscription 9 étapes sans paiement (R-MKT-06, R-ABO-07).
 */
final class AdvanceSubscriptionIntent
{
    public function start(?string $ip = null): SubscriptionIntent
    {
        return SubscriptionIntent::query()->create([
            'current_step' => 1,
            'status' => 'in_progress',
            'data' => [],
            'ip_address' => $ip,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function saveStep(SubscriptionIntent $intent, int $step, array $payload): SubscriptionIntent
    {
        if ($intent->status !== 'in_progress') {
            throw new InvalidArgumentException('Cette demande de souscription est déjà finalisée.');
        }
        if ($step < 1 || $step > SubscriptionIntent::TOTAL_STEPS) {
            throw new InvalidArgumentException('Étape invalide.');
        }

        return DB::transaction(function () use ($intent, $step, $payload): SubscriptionIntent {
            $data = array_merge($intent->data ?? [], $payload);

            if (isset($payload['plan_code'])) {
                $code = (string) $payload['plan_code'];
                $plan = Plan::query()->where('code', $code)->where('is_active', true)->where('is_public', true)->first();
                if ($plan === null) {
                    throw new InvalidArgumentException('Offre introuvable ou non publique.');
                }
                $intent->plan_code = $plan->code;
            }
            if (isset($payload['billing_cycle'])) {
                $cycle = (string) $payload['billing_cycle'];
                if (! in_array($cycle, ['monthly', 'yearly'], true)) {
                    throw new InvalidArgumentException('Période de facturation invalide.');
                }
                $intent->billing_cycle = $cycle;
            }
            if (isset($payload['email'])) {
                $intent->email = mb_strtolower((string) $payload['email']);
            }
            if (isset($payload['company_name'])) {
                $intent->company_name = (string) $payload['company_name'];
            }

            $intent->data = $data;

            if ($step === SubscriptionIntent::TOTAL_STEPS) {
                $intent->status = 'submitted';
                $intent->current_step = SubscriptionIntent::TOTAL_STEPS;
            } else {
                // Après validation de l'étape N, afficher N+1.
                $intent->current_step = min($step + 1, SubscriptionIntent::TOTAL_STEPS);
            }

            $intent->save();

            if ($intent->status === 'submitted') {
                $notifyTo = SiteSetting::getValue('leads_notify_email');
                if (is_string($notifyTo) && filter_var($notifyTo, FILTER_VALIDATE_EMAIL)) {
                    Notification::route('mail', $notifyTo)
                        ->notify(new SubscriptionIntentSubmittedNotification($intent));
                }
            }

            return $intent->refresh();
        });
    }
}
