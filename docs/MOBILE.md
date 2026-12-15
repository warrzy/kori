# Mobile, PWA et Capacitor (LOT 01.2 — préparation)

## Objectif 01.2

Préparer l’installabilité et le shell mobile **sans** synchronisation financière hors ligne (réservée au LOT 11, R-OFF-02).

## PWA

- `public/manifest.webmanifest` : nom, icônes, `start_url`, `display: standalone`.
- Service worker `public/sw.js` : cache des **fichiers statiques** et page hors connexion uniquement (R-OFF-01).  
  **Interdit** : cache de données financières, pièces, jetons, réponses API métier.
- Page `public/offline.html` (français).

## Capacitor-ready

- Fichier `capacitor.config.ts` (appId `ci.kori.app`, webDir `public/build` ou doc associée).
- Les paquets `@capacitor/*` ne sont pas obligatoires au LOT 01.2 ; l’ajout se fait au moment du packaging natif.
- API déjà conçue pour appareils (jetons Sanctum + `device_id` / platform).

## Tests

Playwright mobile (Pixel 7) couvre le responsive web. Builds Capacitor iOS/Android : hors CI actuelle (à documenter au packaging).
