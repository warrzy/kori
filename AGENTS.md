# AGENTS.md — Instructions permanentes multi-agents (KORI CAISSE)

Ce fichier complète [`CLAUDE.md`](CLAUDE.md) pour tout agent (Cursor Cloud, Claude Code,
sous-agents). En cas de conflit, **CLAUDE.md** et les règles marquées **[BLOQUANT]** priment.

## Produit et lot courant

- Produit : **KORI CAISSE** — SaaS de gestion de caisse OHADA / SYSCOHADA (`docs/LOTS.md`, `docs/REGLES.md`).
- Nom affiché UI / e-mails / PWA : **KORI CAISSE** (composant `BrandLogo.vue`).
- Design system émeraude à conserver : `#0F766E` / `#115E59` / `#CCFBF1`, fond `#F8FAFC`, Plus Jakarta Sans, Lucide.
- Lot actif : **LOT 01.4** (site commercial / landing / CMS) sur socle **LOT 01.2** + UI **LOT 01.3**.
- **Ne jamais démarrer le LOT 02** sans validation produit explicite.
- Branche de développement : `lot-01.2` / `lot-01.4-landing-page` (ou branche agent dérivée). `main` = versions validées uniquement.

## Règles non négociables

1. Pas de force-push, pas de merge automatique, pas de secrets dans Git.
2. Pas de déploiement production sans autorisation explicite. Recette VPS via `make deploy-staging` uniquement ; ne jamais toucher d’autres conteneurs hors projet Docker `kori`.
3. Ne jamais skip / désactiver / affaiblir un test. Cause racine d’abord.
4. UI 100 % français. Code anglais. Docs et commits français (`type(module): message`).
5. Isolation `company_id` + `BelongsToCompany` ; Money en entiers + devise ; AuditLogger sur actions de caisse.
6. Contrôleur → FormRequest → Action → Modèle ; Policies ; modules via `config/kori.php`.
7. Mettre à jour `docs/ETAT.md` en fin de session significative.

## Sous-lots LOT 01.2 (périmètre autorisé)

| Domaine | Module / zone | Notes |
|---|---|---|
| Super Admin | `Platform` `/super-admin` | TOTP obligatoire (R-PLA-01) ; pas de montants clients (R-PLA-02) |
| Abonnements | `Billing` | Limites / features ; pas de PSP réel (R-ABO-07) |
| API | `/api/v1` Sanctum | Mêmes Actions que le web (R-API-01) |
| Messagerie | `Messaging` | Architecture SMTP ; sandbox hors prod ; secrets chiffrés (R-MSG-*) |
| PWA / mobile | docs + manifest / SW minimal | Pas de sync financière hors ligne (R-OFF-02) ; Capacitor-ready |
| POS | `Hardware` | Interfaces + simulateurs ; **aucune compatibilité hardware réelle revendiquée** |
| Intégrations | `Integrations` | Contrats + webhooks signés ; **ne pas modifier** les dépôts Ecom-TRANS, restogest, etc. |

## Boucles de vérification

### Boucles Makefile (repo)

| Loop | Commande |
|---|---|
| LOOP 1 | `make verify-fast` |
| LOOP 2 | `make verify-feature` |
| LOOP 3 | `make verify` |
| LOOP 9 UI | `make verify-ui` / `.\scripts\kori.ps1 verify-ui` |
| LOOP 10 Marketing | `make verify-marketing` / `.\scripts\kori.ps1 verify-marketing` |
| Recette VPS | `make verify-server` / `.\scripts\install-kori-vps.ps1` |
| Préprod HTTPS | `sudo bash deploy/setup-preprod-https.sh` / `make setup-preprod-https` · smokes `make smoke-preprod-https` |
| Recette Docker CI | Job GitHub « Recette Docker » — **≠** VPS réel |

### Dix loops produit + UI + marketing (documenter l’état dans ETAT)

1. Qualité (Pint, PHPStan, ESLint, vue-tsc, Vitest)
2. E2E Playwright (desktop / tablette / mobile)
3. Non-régression LOT 01 (Pest Unit/Feature/Isolation)
4. Mobile / responsive (+ prep Capacitor)
5. API `/api/v1`
6. SaaS / Super Admin
7. Mail (Mailpit en recette VPS ; `array`/`log` en tests — pas d’envoi réel)
8. Interop / webhooks signés (POS = simulateurs uniquement)
9. UI/UX visuelle (`verify-ui`, captures)
10. Site commercial (`verify-marketing`, landing, CMS, souscription, SEO)

Préprod : connexion via **`/connexion`** ; site public **sans** Basic Auth Nginx ; auth Laravel +
Bearer API ; pas de mixed content (Vite/Inertia/Ziggy/Sanctum/PWA sous
`APP_URL=https://preprod.koricaisse.com`).

## Coordination multi-agents

- Un agent = une branche `cursor/<sujet>-XXXX` dérivée de `lot-01.2` ; une PR par branche.
- Ne pas écraser le travail d’un autre agent : rebase/merge explicite, pas de force-push.
- Rapport d’audit / livrables projet : respecter les chemins store assignés par le coordinateur.
- Preuves : logs CI ou sortie `verify-server` avant de déclarer une fonctionnalité validée.

## Références

| Doc | Rôle |
|---|---|
| `CLAUDE.md` | Règles bloquantes projet |
| `docs/LOTS.md` | Roadmap des lots (dont 01.1 / 01.2) |
| `docs/REGLES.md` | Règles métier `R-xxx-nn` |
| `docs/ETAT.md` | Avancement réel |
| `docs/API.md` | Contrat API v1 |
| `docs/SAAS.md` | Super Admin / offres |
| `docs/SMTP.md` | Messagerie transactionnelle |
| `docs/POS_HARDWARE.md` | Fondations POS |
| `docs/MOBILE.md` | PWA / Capacitor |
| `docs/INTEGRATIONS.md` | Webhooks / écosystème |
| `PROMPT-01.md` / `PROMPT-01.2.md` | Briefs d’exécution |
