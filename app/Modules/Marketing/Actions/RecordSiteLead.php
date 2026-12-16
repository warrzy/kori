<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Actions;

use App\Modules\Marketing\Enums\LeadStatus;
use App\Modules\Marketing\Enums\LeadType;
use App\Modules\Marketing\Models\SiteLead;
use App\Modules\Marketing\Notifications\SiteLeadReceivedNotification;
use App\Modules\Messaging\Services\AdminMailNotifier;
use Illuminate\Support\Facades\DB;

/**
 * Enregistre une demande entrante et notifie l'équipe (Mailpit en staging).
 */
final class RecordSiteLead
{
    public function __construct(private readonly AdminMailNotifier $adminMail) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(LeadType $type, array $data, ?string $ip = null): SiteLead
    {
        return DB::transaction(function () use ($type, $data, $ip): SiteLead {
            $lead = SiteLead::query()->create([
                'type' => $type,
                'name' => $data['name'],
                'email' => mb_strtolower((string) $data['email']),
                'phone' => $data['phone'] ?? null,
                'company_name' => $data['company_name'] ?? null,
                'message' => $data['message'] ?? null,
                'payload' => $data['payload'] ?? null,
                'status' => LeadStatus::New,
                'ip_address' => $ip,
            ]);

            // R-MSG-08 — contact / démo / devis / partenariat.
            $this->adminMail->notify(new SiteLeadReceivedNotification($lead));

            return $lead;
        });
    }
}
