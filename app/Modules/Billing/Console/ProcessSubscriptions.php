<?php

declare(strict_types=1);

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Services\SubscriptionManager;
use Illuminate\Console\Command;

final class ProcessSubscriptions extends Command
{
    protected $signature = 'kori:subscriptions:process';

    protected $description = 'Fins d\'essai et de période, délai de grâce, suspensions (R-ABO-06)';

    public function handle(SubscriptionManager $manager): int
    {
        $result = $manager->process();
        $this->info(sprintf('Expirés : %d, en attente de paiement : %d, suspendus : %d', $result['expired'], $result['past_due'], $result['suspended']));

        return self::SUCCESS;
    }
}
