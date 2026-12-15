# État d'avancement KORI

_Mis à jour le 15/12/2026 (LOT 01.4 — CI 8/8 verte, attente digitouch)._

| Élément | Valeur |
|---|---|
| Lot en cours | **LOT 01.4** — site commercial (landing, CMS, souscription) |
| Socle | LOT 01.2 consolidé + UI LOT 01.3 émeraude |
| Branche | `lot-01.4-landing-page` (restackée sur `lot-01.2`@`c7f9ac6` après merge PR #8) |
| SHA CI 8/8 (PR #9) | **`eeb70dc`** — LOOP 1+2 + Recette Docker |
| HEAD | docs ETAT post-vert (après `eeb70dc`) |
| Merge | **Non** — en attente du feu vert digitouch |
| Lot suivant | LOT 02 — **interdit** sans validation produit |
| Production / `main` | **Non** — pas de merge `main`, pas de prod |
| Marque UI | **KORI CAISSE** · design émeraude conservé |

## Base de branche (note)

- Branche 01.4 initialement créée depuis `41b3913` (PR #8 non mergée).
- PR [#8](https://github.com/warrzy/kori/pull/8) **mergée** → tip `origin/lot-01.2` = `c7f9ac6`.
- Restack : `lot-01.4-landing-page` rebasée sur `c7f9ac6` (lease-push) ; HEAD marketing `badb30b`.

## LOT 01.4 — périmètre livré (cette branche)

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
| 1–3 | Makefile / CI | **8/8 vert** @ `eeb70dc` (PR #9) |
| 9 | UI/UX | Conservé (`verify-ui`) |
| 10 | Marketing | `verify-marketing` ajouté |

## Blocages

1. SSH agent cloud : Permission denied vers le VPS — pas de deploy depuis l'agent.
2. PHP/Docker absents de l'environnement agent cloud de ce run — validation via CI GitHub.
3. Merge PR #9 → `lot-01.2` : **attente feu vert digitouch**.

## CI Recette Docker (corrigé)

- Échec PR @ `8a56bed` run `49671341464` : `toomanyrequests` (course push+PR).
- Correctif `eeb70dc` : redis + bases Dockerfile → ECR ; `kc_retry` ; concurrency par SHA.
- **Résultat :** CI 8/8 verte sur `eeb70dc`.

## Dette / vigilance

- Tarifs offres non fixés (R-ABO-08) — volontaire.
- Pages légales seedées en **brouillon** — publication après validation métier.
- Pas de merge auto, pas de prod, pas de LOT 02.
