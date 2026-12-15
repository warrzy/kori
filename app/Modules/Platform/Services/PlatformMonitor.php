<?php

declare(strict_types=1);

namespace App\Modules\Platform\Services;

use App\Modules\Messaging\Models\MailLog;
use App\Modules\Messaging\Services\MailSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Throwable;

/**
 * État réel des services applicatifs (R-PLA-04). Aucune valeur simulée.
 */
final readonly class PlatformMonitor
{
    public const string HEARTBEAT_KEY = 'kori:scheduler:heartbeat';

    public function __construct(private MailSettings $mail) {}

    /**
     * @return list<array{key: string, label: string, status: string, detail: string}>
     */
    public function services(): array
    {
        return [
            $this->check('database', 'Base de données', function (): string {
                DB::select('select 1');

                return DB::connection()->getDriverName().' — '.DB::connection()->getDatabaseName();
            }),
            $this->check('redis', 'Redis', function (): string {
                if (config('database.redis.client') === null || ! in_array('redis', [config('cache.default'), config('queue.default'), config('session.driver')], true)) {
                    return 'non utilisé dans cet environnement';
                }
                Redis::connection()->ping();

                return 'connecté';
            }),
            $this->check('queue', 'Files d\'attente', fn (): string => config('queue.default').' — '.$this->queueSize().' tâche(s) en attente, '.$this->failedJobs().' en échec'),
            $this->scheduler(),
            $this->check('mail', 'Messagerie', fn (): string => ($this->mail->enabled() ? 'activée' : 'désactivée').' — '.($this->mail->sandbox() ? 'bac à sable' : 'production').' — mailer '.config('mail.default')),
        ];
    }

    public function queueSize(): int
    {
        try {
            return Queue::size();
        } catch (Throwable) {
            return 0;
        }
    }

    public function failedJobs(): int
    {
        try {
            return DB::table('failed_jobs')->count();
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * @return array{sent_24h: int, failed_24h: int, queued: int}
     */
    public function mailStats(): array
    {
        $since = now()->subDay();

        return [
            'sent_24h' => MailLog::query()->where('status', MailLog::STATUS_SENT)->where('created_at', '>=', $since)->count(),
            'failed_24h' => MailLog::query()->where('status', MailLog::STATUS_FAILED)->where('created_at', '>=', $since)->count(),
            'queued' => MailLog::query()->where('status', MailLog::STATUS_QUEUED)->count(),
        ];
    }

    /**
     * @return array{key: string, label: string, status: string, detail: string}
     */
    private function scheduler(): array
    {
        $beat = Cache::get(self::HEARTBEAT_KEY);
        if (! is_int($beat)) {
            return ['key' => 'scheduler', 'label' => 'Planificateur', 'status' => 'unknown', 'detail' => 'aucun battement reçu'];
        }
        $age = time() - $beat;

        return ['key' => 'scheduler', 'label' => 'Planificateur', 'status' => $age < 180 ? 'ok' : 'error', 'detail' => 'dernier battement il y a '.$age.' s'];
    }

    /**
     * @param  callable(): string  $probe
     * @return array{key: string, label: string, status: string, detail: string}
     */
    private function check(string $key, string $label, callable $probe): array
    {
        try {
            return ['key' => $key, 'label' => $label, 'status' => 'ok', 'detail' => $probe()];
        } catch (Throwable $e) {
            return ['key' => $key, 'label' => $label, 'status' => 'error', 'detail' => mb_substr($e->getMessage(), 0, 200)];
        }
    }
}
