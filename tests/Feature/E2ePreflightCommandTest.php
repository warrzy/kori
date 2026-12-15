<?php

declare(strict_types=1);

it('dump un JSON de préflight e2e et refuse l\'isolation hors kori_e2e', function (): void {
    $this->artisan('kori:e2e-preflight')
        ->expectsOutputToContain('"db":"kori_test"')
        ->expectsOutputToContain('"secure":')
        ->assertExitCode(1);
});
