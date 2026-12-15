# Roadmap KORI

Le détail de chaque lot (périmètre, critères d'acceptation) est dans [`LOTS.md`](LOTS.md).

## Processus de livraison d'un lot

```
Développement (LOOP 1/2/3) → push branche lot-NN → CI GitHub verte
  → déploiement en recette VPS (make deploy-staging) → make verify-server vert
  → validation technique → recette métier par le propriétaire du produit
  → fusion dans main (version validée) → démarrage du lot suivant
```

## Calendrier indicatif

| Lot | Thème | Statut |
|---|---|---|
| 01 | Socle technique, caisses et sessions | CI verte ; VPS à exécuter |
| 01.2 | Plateforme SaaS, API, SMTP, PWA, POS, intégrations | En cours |
| 02 | Mouvements de caisse et brouillard | En attente de la validation du LOT 01 |
| 03 | Référentiels commerciaux | — |
| 04 | Ventes, facturation, encaissements | — |
| 05 | Achats, dépenses, décaissements | — |
| 06 | Stocks | — |
| 07 | Mobile Money | — |
| 08 | Banque, virements de fonds, rapprochements | — |
| 09 | Comptabilité SYSCOHADA | — |
| 10 | États financiers, fiscalité, reporting | — |
| 11 | Hors connexion (PWA) | — |
| 12 | Multi-sites, administration SaaS, abonnements | — |
| 13 | Durcissement et mise en production | — |

## Branches

- `lot-NN` : développement du lot, déployé en recette.
- `main` : uniquement les versions validées (fusion après validation métier, jamais de force push).
