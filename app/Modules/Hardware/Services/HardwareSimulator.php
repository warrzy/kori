<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Services;

use App\Modules\Core\Tenancy\CurrentCompany;
use Illuminate\Support\Facades\Cache;

/**
 * État des périphériques virtuels, par entreprise (développement et recette).
 * Permet de simuler les pannes : imprimante hors ligne, plus de papier, terminal déconnecté,
 * paiement refusé / en attente / expiré. Jamais utilisé pour des paiements réels.
 */
final readonly class HardwareSimulator
{
    public const array DEFAULT_STATE = [
        'printer_online' => true,
        'paper' => true,
        'drawer_open' => false,
        'drawer_sensor' => true,
        'scale_grams' => null,
        'display' => [],
        'payment_scenario' => 'approve', // approve, decline, pending, expire
        'network' => true,
        'tickets' => [],
        'payments' => [],
        'scans' => [],
    ];

    public function __construct(private CurrentCompany $current) {}

    /**
     * @return array<string, mixed>
     */
    public function state(): array
    {
        /** @var array<string, mixed> $state */
        $state = Cache::get($this->key(), []);

        return array_merge(self::DEFAULT_STATE, $state);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    public function update(array $changes): array
    {
        $state = array_merge($this->state(), $changes);
        Cache::put($this->key(), $state, now()->addDays(7));

        return $state;
    }

    /**
     * @param  list<string>  $preview
     */
    public function recordTicket(string $title, int $width, array $preview, bool $duplicate): void
    {
        $tickets = (array) $this->state()['tickets'];
        array_unshift($tickets, ['title' => $title, 'width' => $width, 'lines' => $preview, 'duplicate' => $duplicate, 'printed_at' => now()->toIso8601String()]);
        $this->update(['tickets' => array_slice($tickets, 0, 10)]);
    }

    public function reset(): void
    {
        Cache::forget($this->key());
    }

    private function key(): string
    {
        return 'kori:hardware-simulator:'.($this->current->id() ?? 'none');
    }
}
