# État d'avancement KORI

_Mis à jour le 16/12/2026 (tests messagerie SMTP / bac à sable sur `cursor/smtp-messaging-4891`)._

| Élément | Valeur |
|---|---|
| Lot | **LOT 01.4** — site commercial **mergé** dans `lot-01.2` |
| Tip `lot-01.2` | **`7a808ba`** (merge PR #9) |
| SHA CI 8/8 pré-merge | `8258869` / correctif Recette `eeb70dc` |
| Déploiement préprod | **Non exécuté** depuis l’agent (SSH + secrets `STAGING_*` absents) |
| Lot suivant | LOT 02 — **interdit** sans validation produit |
| Production / `main` | **Non** — pas de merge `main`, pas de prod |
| Marque UI | **KORI CAISSE** · design émeraude conservé |

## Base / merge

- PR [#8](https://github.com/warrzy/kori/pull/8) mergée → `c7f9ac6`.
- PR [#9](https://github.com/warrzy/kori/pull/9) mergée (digitouch) → tip **`7a808ba`**.
- Deploy VPS à faire hors agent : `make deploy-staging REF=7a808ba08a4db18a9ff1feb39e1bfe5080210886`.

## LOT 01.4 — périmètre livré

| Domaine | État |
|---|---|
| Landing `/` + pages marketing FR | Présent (module `Marketing`) |
| CMS `/super-admin/site/*` | Pages, FAQ, SEO, médias, leads |
| Souscription 9 étapes sans paiement | `/souscription` |
| Formulaires contact / démo / devis / partenariat | Leads + notif sandbox |
| SEO robots noindex + sitemap | `/robots.txt`, `/sitemap.xml` |
| Tarifs depuis plans Super Admin | R-ABO-08 « Tarif à définir » ; seed n'écrase pas |
| `kori:platform-admin` | CLI uniquement — tests anti auto-élévation |
| LOOP 10 / `make verify-marketing` | Script + CI structurelle + Pest Marketing |
| Auth `/connexion` `/inscription` | Conservée |

## LOT 01.2 / 01.3 — rappel

Voir historique : Super Admin, Billing, API, Messaging, PWA, POS simulateurs, intégrations,
design émeraude, préprod HTTPS `preprod.koricaisse.com`.

## Boucles

| # | Loop | État |
|---|---|---|
| 1–3 | Makefile / CI | **8/8 vert** pré-merge (`8258869`) |
| 9 | UI/UX | Conservé (`verify-ui`) |
| 10 | Marketing | `verify-marketing` dans `lot-01.2` |

## Blocages

1. SSH agent cloud : `Permission denied` vers `root@147.79.118.212` — pas de deploy.
2. Secrets GitHub `STAGING_*` (env `recette`) absents — workflow deploy = no-op.
3. Préprod HTTPS : Basic Auth 401 sans pass VPS (`/root/.kori-preprod-basic-auth`).

## CI Recette Docker (corrigé, historique)

- Échec @ `8a56bed` : `toomanyrequests` ; correctif `eeb70dc` (ECR + retries + concurrency SHA).

## Messagerie (LOT 01.2 — compléments)

- Module `Messaging` déjà opérationnel : admin `/super-admin/emails`, Mailpit recette, `mail_logs`.
- **Ajouté** : suite Pest `tests/Feature/Messaging/*` (array mailer, Super Admin, gabarits HTML), `docs/SMTP.md` enrichi.
- Dette : aperçu HTML des gabarits dans l’admin (non prioritaire).

## Dette / vigilance

- Tarifs offres non fixés (R-ABO-08) — volontaire.
- Pages légales seedées en **brouillon** — publication après validation métier.
- Pas de merge auto, pas de prod, pas de LOT 02.
