# SaaS — Super Admin, offres, abonnements et CMS (LOT 01.2+)

## Super Admin (`/super-admin`)

- Comptes `users.is_platform_admin` — **uniquement** via `php artisan kori:platform-admin` (R-MKT-08).
  Aucune route web ne permet de s'auto-promouvoir ni de promouvoir un client.
- Création : mot de passe aléatoire affiché **une seule fois** (jamais d'argument CLI ni secret dans git).
- Promotion d'un compte déjà membre d'une entreprise cliente : confirmation obligatoire, ou `--force`.
- Double authentification TOTP + reconfirmation mot de passe (R-PLA-01).
- Compteurs uniquement : pas de montants / écarts / justificatifs clients (R-PLA-02).
- Journal `platform_audit_logs` (R-PLA-03). États vides explicites si fonctionnalité absente (R-PLA-04).
- Routes principales : dashboard, entreprises (suspension / offre), utilisateurs, abonnements, offres, paiements (placeholder sans PSP), e-mails, paramètres, audit, monitoring.

## CMS site commercial (`/super-admin/site/*`)

Présent dans `lot-01.2` (module `Marketing`, chargé depuis `Platform/routes.php`) :

| Zone | Capacité |
|---|---|
| Dashboard CMS | Vue d’ensemble |
| Accueil | Édition héro / extrait / contenu / SEO (slug `home` verrouillé) — PR **#10** |
| Pages | CRUD, publication / brouillon, aperçu |
| FAQ | CRUD |
| SEO | Paramètres globaux |
| Contacts | Liste + filtres (PR **#10**) |
| Demandes démo | Liste + filtres (PR **#10**) |
| Demandes (leads) | Liste + marquage traité |
| Médias | Upload / téléchargement / suppression (throttle upload) |

Routes CMS (PR #10) : `/super-admin/site/{accueil,pages,faq,seo,contacts,demandes-demo,medias,demandes}`.

Site public : `/` → `SiteController@home` (landing) ; auth métier inchangée (`/connexion`).

## Offres et limites (R-ABO-*)

Offres provisoires installées par `php artisan kori:plans:install` : Découverte, Essentiel, Professionnel, Entreprise.  
Tarifs : `null` → affichage « Tarif à définir » (R-ABO-08). Aucun PSP connecté (R-ABO-07).

Limites contrôlées à la création (`PlanLimits` + `UsageCounter`) : utilisateurs (invitations comprises), caisses, établissements, stockage, terminaux.

## Suspension (R-ABO-05)

Entreprise suspendue : accès métier web/API bloqué ; profil et changement d’entreprise restent possibles.
