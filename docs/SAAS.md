# SaaS — Super Admin, offres et abonnements (LOT 01.2)

## Super Admin (`/super-admin`)

- Comptes `users.is_platform_admin` (commande `php artisan kori:platform-admin`).
- Double authentification TOTP + reconfirmation mot de passe (R-PLA-01).
- Compteurs uniquement : pas de montants / écarts / justificatifs clients (R-PLA-02).
- Journal `platform_audit_logs` (R-PLA-03). États vides explicites si fonctionnalité absente (R-PLA-04).

## Offres et limites (R-ABO-*)

Offres provisoires installées par `php artisan kori:plans:install` : Découverte, Essentiel, Professionnel, Entreprise.  
Tarifs : `null` → affichage « Tarif à définir » (R-ABO-08). Aucun PSP connecté (R-ABO-07).

Limites contrôlées à la création (`PlanLimits` + `UsageCounter`) : utilisateurs (invitations comprises), caisses, établissements, stockage, terminaux.

## Suspension (R-ABO-05)

Entreprise suspendue : accès métier web/API bloqué ; profil et changement d’entreprise restent possibles.
