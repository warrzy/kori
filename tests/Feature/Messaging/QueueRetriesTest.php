<?php

declare(strict_types=1);

use App\Modules\Messaging\Notifications\KoriNotification;
use App\Modules\Messaging\Notifications\SmtpTestNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

it('[SC-MSG-06] limite les tentatives d’envoi à 3 avec backoff', function () {
    $notification = new SmtpTestNotification;
    expect($notification)->toBeInstanceOf(KoriNotification::class)
        ->and($notification->tries)->toBe(3)
        ->and($notification->backoff)->toBe([30, 120])
        ->and($notification)->toBeInstanceOf(ShouldQueue::class);
});
