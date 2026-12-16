<?php

declare(strict_types=1);

use App\Modules\Messaging\Models\MailLog;
use App\Modules\Messaging\Notifications\InvitationNotification;
use App\Modules\Messaging\Notifications\ResetPasswordNotification;
use App\Modules\Messaging\Notifications\VerifyEmailNotification;
use App\Modules\Messaging\Notifications\WelcomeNotification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Notification;

it('[SC-MSG-05] rend les gabarits HTML FR critiques (marque + responsive)', function () {
    [$user, $company] = actingAsMember();

    $notifications = [
        new WelcomeNotification($company->id, $company->name),
        new VerifyEmailNotification,
        new ResetPasswordNotification('token-secret-never-in-log'),
        new InvitationNotification($company->id, $company->name, 'Caissier', 'Alice', 'inv-uuid', 'invite-token-secret'),
    ];

    foreach ($notifications as $notification) {
        /** @var MailMessage $mail */
        $mail = $notification->toMail($user);
        $view = $mail->view;
        $htmlView = is_array($view) ? $view['html'] : $view;
        $html = view($htmlView, $mail->viewData)->render();

        expect($html)->toContain('KORI CAISSE')
            ->and($html)->toContain('lang="fr"')
            ->and($html)->toContain('max-width:600px')
            ->and($html)->toContain('#0f766e');
    }
});

it('[SC-MSG-05] n’historise jamais les jetons dans MailLog', function () {
    [$user, $company] = actingAsMember();

    Notification::sendNow($user, new ResetPasswordNotification('token-secret-never-in-log'));
    Notification::sendNow($user, new InvitationNotification(
        $company->id,
        $company->name,
        'Caissier',
        'Alice',
        'inv-uuid-hist',
        'invite-token-secret',
    ));

    $payload = MailLog::query()
        ->where('recipient', $user->email)
        ->get(['subject', 'error', 'type', 'dedup_key'])
        ->toJson();

    expect($payload)->not->toContain('token-secret-never-in-log')
        ->and($payload)->not->toContain('invite-token-secret');
});

it('expose la structure des types prévus dans la config', function () {
    $planned = collect(config('kori.notifications'))
        ->filter(fn (array $t) => $t['status'] === 'planned');

    expect($planned->keys()->all())->toContain('sales.receipt_pdf')
        ->and($planned->keys()->all())->toContain('reports.daily_cash')
        ->and(is_dir(resource_path('views/emails/types')))->toBeTrue()
        ->and(is_file(resource_path('views/emails/layout.blade.php')))->toBeTrue();
});
