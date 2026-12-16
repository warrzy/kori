<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Messaging\Models\MailLog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MailLog>
 */
class MailLogFactory extends Factory
{
    protected $model = MailLog::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'company_id' => null,
            'user_id' => null,
            'type' => 'platform.smtp_test',
            'recipient' => fake()->safeEmail(),
            'subject' => 'E-mail de test KORI CAISSE',
            'status' => MailLog::STATUS_SENT,
            'dedup_key' => null,
            'mailer' => 'array',
            'sandbox' => true,
            'error' => null,
            'attempts' => 1,
            'queued_at' => now()->subMinute(),
            'sent_at' => now(),
            'failed_at' => null,
        ];
    }

    public function forCompanyId(int $companyId): static
    {
        return $this->state(fn (): array => [
            'company_id' => $companyId,
            'type' => 'account.welcome',
            'subject' => 'Bienvenue sur KORI CAISSE',
            'dedup_key' => 'account.welcome:welcome:'.fake()->unique()->safeEmail(),
        ]);
    }

    public function queued(): static
    {
        return $this->state(fn (): array => [
            'status' => MailLog::STATUS_QUEUED,
            'sent_at' => null,
        ]);
    }
}
