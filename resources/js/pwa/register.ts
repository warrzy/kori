/**
 * Enregistrement du service worker (R-OFF-01).
 * N'active rien en environnement de test / hors navigateur sécurisé.
 */
export function registerServiceWorker(): void {
    if (typeof window === 'undefined' || !('serviceWorker' in navigator)) {
        return;
    }
    if (import.meta.env.DEV) {
        return;
    }

    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // Échec silencieux : l'app web reste utilisable sans PWA.
        });
    });
}
