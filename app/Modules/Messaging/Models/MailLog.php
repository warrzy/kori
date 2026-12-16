<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Models;

use App\Modules\Core\Tenancy\HasUuid;
use Database\Factories\MailLogFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Historique d'envoi (R-MSG-01) : métadonnées uniquement, jamais de contenu, jeton ni mot de passe.
 *
 * Exception documentée au trait BelongsToCompany : company_id est nul pour les messages de la
 * plateforme. Les écrans d'une entreprise filtrent explicitement par forCompany() (R-MSG-06).
 *
 * @property int $id
 * @property string $uuid
 * @property int|null $company_id
 * @property int|null $user_id
 * @property string $type
 * @property string $recipient
 * @property string|null $subject
 * @property string $status
 * @property string|null $dedup_key
 * @property string|null $mailer
 * @property bool $sandbox
 * @property string|null $error
 * @property int $attempts
 * @property Carbon|null $queued_at
 * @property Carbon|null $sent_at
 * @property Carbon|null $failed_at
 * @property Carbon $created_at
 */
class MailLog extends Model
{
    /** @use HasFactory<MailLogFactory> */
    use HasFactory;

    use HasUuid;

    protected static function newFactory(): MailLogFactory
    {
        return MailLogFactory::new();
    }

    public const string STATUS_QUEUED = 'queued';

    public const string STATUS_SENT = 'sent';

    public const string STATUS_FAILED = 'failed';

    public const string STATUS_SKIPPED = 'skipped';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'sandbox' => 'boolean',
            'attempts' => 'integer',
            'queued_at' => 'datetime',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<MailLog>  $query
     */
    public function scopeForCompany(Builder $query, int $companyId): void
    {
        $query->where('company_id', $companyId);
    }

    /**
     * @return array<string, mixed>
     */
    public function toPresentation(): array
    {
        return [
            'uuid' => $this->uuid,
            'type' => $this->type,
            'type_label' => config('kori.notifications.'.$this->type.'.label', $this->type),
            'recipient' => $this->recipient,
            'subject' => $this->subject,
            'status' => $this->status,
            'sandbox' => $this->sandbox,
            'error' => $this->error,
            'attempts' => $this->attempts,
            'created_at' => $this->created_at->toIso8601String(),
            'sent_at' => $this->sent_at?->toIso8601String(),
            'failed_at' => $this->failed_at?->toIso8601String(),
        ];
    }
}
