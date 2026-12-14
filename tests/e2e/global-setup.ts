import { execSync } from 'node:child_process';

/** Réinitialise la base e2e avec les données de démonstration avant la campagne. */
export default function globalSetup(): void {
    execSync('php artisan kori:e2e-reset --env=e2e', { stdio: 'inherit' });
}
