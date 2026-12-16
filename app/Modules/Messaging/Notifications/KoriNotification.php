<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Notifications;

use App\Models\User;
use App\Modules\Messaging\Models\MailLog;
use App\Modules\Messaging\Services\MailConfigurator;
use App\Modules\Messaging\Services\MailSettings;
use App\Modules\Messaging\Services\NotificationPreferences;
use App\Modules\Messaging\Services\SmtpTester;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Throwable;

/**
 * Base des e-mails KORI : file d'attente, 3 tentatives (R-MSG-01), dédoublonnage (R-MSG-02),
 * préférences (R-MSG-05), historique sans contenu (R-MSG-01), bac à sable (R-MSG-03).
 */
abstract class KoriNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    /** Clé du type, définie dans config('kori.notifications'). */
    abstract public function type(): string;

    abstract protected function subject(): string;

    /**
     * Contenu affiché par le gabarit emails.notification.
     *
     * @return array{title: string, intro: list<string>, rows?: array<string, string>, action?: array{label: string, url: string}, outro?: list<string>, tone?: string}
     */
    abstract protected function content(object $notifiable): array;

    /** Entreprise concernée (isolation de l'historique) ; null = message plateforme. */
    public function companyId(): ?int
    {
        return null;
    }

    /** Clé fonctionnelle : un même événement n'envoie qu'une fois le même e-mail au même destinataire. */
    protected function dedupBase(): ?string
    {
        return null;
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        if ($channel !== 'mail') {
            return true;
        }

        $recipient = $this->recipient($notifiable);
        $userId = $notifiable instanceof User ? $notifiable->id : null;
        $settings = app(MailSettings::class);

        if (! $settings->enabled() || ! app(NotificationPreferences::class)->wants($userId, $this->companyId(), $this->type())) {
            $this->log($recipient, $userId, MailLog::STATUS_SKIPPED, null);

            return false;
        }

        $dedup = $this->dedupBase() !== null ? $this->type().':'.$this->dedupBase().':'.$recipient : null;
        if ($dedup !== null) {
            $existing = MailLog::query()->where('dedup_key', $dedup)->first();
            if ($existing !== null && $existing->uuid !== $this->id) {
                return false; // doublon : déjà envoyé pour cet événement
            }
            if ($existing !== null) {
                $existing->increment('attempts'); // nouvelle tentative du même message

                return true;
            }
        }

        try {
            $this->log($recipient, $userId, MailLog::STATUS_QUEUED, $dedup);
        } catch (UniqueConstraintViolationException) {
            return false; // course entre deux envois du même événement
        }

        app(MailConfigurator::class)->apply();

        return true;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $content = $this->content($notifiable);

        return (new MailMessage)
            ->subject($this->subject())
            ->view(['html' => 'emails.notification', 'text' => 'emails.notification-text'], [
                'content' => $content,
                'subject' => $this->subject(),
                'appName' => config('app.name', 'KORI CAISSE'),
                'appUrl' => config('app.url'),
            ]);
    }

    /** Échec définitif après les tentatives (R-MSG-01). */
    public function failed(Throwable $e): void
    {
        MailLog::query()->where('uuid', $this->id)->update([
            'status' => MailLog::STATUS_FAILED,
            'failed_at' => now(),
            'error' => SmtpTester::sanitize($e->getMessage(), app(MailSettings::class)->password()),
        ]);
    }

    protected function recipient(object $notifiable): string
    {
        if ($notifiable instanceof AnonymousNotifiable) {
            $route = $notifiable->routeNotificationFor('mail');

            return is_string($route) ? $route : (string) array_key_first((array) $route);
        }

        return $notifiable instanceof User ? $notifiable->email : '';
    }

    private function log(string $recipient, ?int $userId, string $status, ?string $dedup): void
    {
        $settings = app(MailSettings::class);
        MailLog::query()->updateOrCreate(['uuid' => $this->id], [
            'company_id' => $this->companyId(),
            'user_id' => $userId,
            'type' => $this->type(),
            'recipient' => mb_substr($recipient, 0, 255),
            'subject' => mb_substr($this->subject(), 0, 255),
            'status' => $status,
            'dedup_key' => $dedup,
            'sandbox' => $settings->isEffectivelySandbox(),
            'mailer' => (string) config('mail.default'),
            'attempts' => 1,
            'queued_at' => now(),
        ]);
    }
}
