# SaaS — Super Admin, offres, abonnements et CMS (LOT 01.2+)

## Super Admin (`/super-admin`)

- Comptes `users.is_platform_admin` (commande `php artisan kori:platform-admin`).
- Double authentification TOTP + reconfirmation mot de passe (R-PLA-01).
- Compteurs uniquement : pas de montants / écarts / justificatifs clients (R-PLA-02).
- Journal `platform_audit_logs` (R-PLA-03). États vides explicites si fonctionnalité absente (R-PLA-04).
- Routes principales : dashboard, entreprises (suspension / offre), utilisateurs, abonnements, offres, paiements (placeholder sans PSP), e-mails, paramètres, audit, monitoring.

## CMS site commercial (`/super-admin/site/*`)

Présent dans `lot-01.2` (module `Marketing`, chargé depuis `Platform/routes.php`) :

| Zone | Capacité |
|---|---|
| Dashboard CMS | Vue d’ensemble |
| Pages | CRUD, publication / brouillon, aperçu |
| FAQ | CRUD |
| SEO | Paramètres globaux |
| Demandes (leads) | Liste + marquage traité |
| Médias | Upload / téléchargement / suppression (throttle upload) |

Enrichissements bootstrap / édition accueil : voir PR ouverte **#10** (LOT 01.5) — ne pas documenter comme mergés tant que la PR n’est pas dans `lot-01.2`.

Site public : `/` → `SiteController@home` (landing) ; auth métier inchangée (`/connexion`).

## Offres et limites (R-ABO-*)

Offres provisoires installées par `php artisan kori:plans:install` : Découverte, Essentiel, Professionnel, Entreprise.  
Tarifs : `null` → affichage « Tarif à définir » (R-ABO-08). Aucun PSP connecté (R-ABO-07).

Limites contrôlées à la création (`PlanLimits` + `UsageCounter`) : utilisateurs (invitations comprises), caisses, établissements, stockage, terminaux.

## Suspension (R-ABO-05)

Entreprise suspendue : accès métier web/API bloqué ; profil et changement d’entreprise restent possibles.
