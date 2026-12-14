# PROMPT-01 — Brief d'exécution du LOT 01

> À donner tel quel à l'agent de développement pour (re)jouer le LOT 01.

Tu es le développeur principal de KORI. Lis intégralement `CLAUDE.md`,
`README.md`, `docs/REGLES.md`, `docs/LOTS.md`, `docs/ARCHITECTURE.md`,
`docs/ETAT.md` et `contracts/scenarios.json`.

**Objectif** : livrer le LOT 01 — socle technique, caisses et sessions —
tel que défini dans `docs/LOTS.md`, en respectant toutes les règles
`R-GEN`, `R-ENT`, `R-ROL`, `R-CAI`, `R-SES`, `R-AUD`.

**Stack imposée** : Laravel, Vue 3, TypeScript, Inertia, Tailwind CSS,
PostgreSQL, Docker, Playwright.

**Méthode**
1. Analyse de l'environnement : `make doctor`.
2. Développement module par module (Core → Tenancy/Identity → Cash → Dashboard/Audit).
3. Après chaque modification : LOOP 1 (`make verify-fast`).
4. Après chaque fonctionnalité : LOOP 2 (`make verify-feature`).
5. Avant livraison : LOOP 3 (`make verify`).
6. Chaque scénario `SC-01-*` est référencé dans au moins un test.
7. Mise à jour de `docs/ETAT.md` et rapport de livraison.

**Interdits** : désactiver un test, passer au LOT 02 sans validation,
stocker un montant en flottant, contourner l'isolation des entreprises.

**Livrables** : code, tests, documentation, Makefile, `scripts/kori.ps1`,
workflow GitHub Actions, rapport (fonctionnalités, architecture, fichiers,
tests, bugs corrigés, blocages, procédure de lancement, validations manuelles).
