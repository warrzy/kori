<?php

declare(strict_types=1);

use App\Modules\Billing\Console\InstallDefaultPlans;
use App\Modules\Core\Authorization\Role;
use App\Modules\Integrations\Models\Integration;

beforeEach(function () {
    $this->artisan(InstallDefaultPlans::class);
});

it('crée une intégration webhook et journalise un test sans HTTP externe (R-INT-01, R-INT-03)', function () {
    [$owner] = actingAsMember(Role::Owner);

    $response = $this->post('/admin/integrations', [
        'name' => 'Ecom-TRANS',
        'callback_url' => 'https://exemple.test/hooks/kori',
        'events' => ['cash.session.opened', 'cash.session.closed'],
    ]);

    $response->assertRedirect()->assertSessionHas('integration_secret');

    $integration = Integration::query()->first();
    expect($integration)->not->toBeNull()
        ->and($integration->name)->toBe('Ecom-TRANS')
        ->and($integration->events)->toContain('cash.session.opened');

    $this->actingAs($owner)
        ->post('/admin/integrations/'.$integration->uuid.'/test')
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($integration->deliveries()->count())->toBe(1)
        ->and($integration->deliveries()->first()?->status)->toBe('succeeded');
});

it('refuse les intégrations à un caissier', function () {
    actingAsMember(Role::Cashier);

    $this->get('/admin/integrations')->assertForbidden();
});
