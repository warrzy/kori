# PROMPT-01.2 — Plateforme SaaS, API, SMTP, PWA, POS, intégrations

## Objectif

Terminer le LOT 01.2 sur la branche `lot-01.2` (ou branche agent dérivée), sans démarrer le LOT 02
et sans déploiement production.

## Sous-lots

1. Super Admin + TOTP
2. Abonnements / offres / limites
3. API REST `/api/v1`
4. Messagerie SMTP (architecture, sandbox)
5. PWA / Capacitor-ready
6. POS fondations + simulateurs
7. Intégrations webhooks signés
8. Docs + `AGENTS.md` + `docs/ETAT.md`

## Critères

- CI verte (LOOP 1/2/3)
- UI française pour Super Admin, terminaux, intégrations
- Tests Feature pour API / SaaS / mail sandbox / webhooks (sans HTTP externe)
- Aucune revendication de compatibilité hardware réelle
