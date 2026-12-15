# Intégrations écosystème (LOT 01.2)

## Principe

KORI expose des **contrats** et des **webhooks signés** pour relier d’autres produits (Ecom-TRANS, restogest, etc.) **sans modifier leurs dépôts**.

## UI

`/admin/integrations` (permission `company.manage`) : création d’une intégration (nom, URL de callback, événements), rotation du secret, journal des livraisons.

## Sécurité

- Secret d’intégration stocké hashé / affiché une seule fois à la création.
- Signature HMAC-SHA256 de l’en-tête `X-Kori-Signature` sur le corps brut (`t=<unix>,v1=<hex>`).
- Timeout court, retries bornés, journal `integration_deliveries` (statut, code HTTP, erreur nettoyée).

## Événements initiaux

`cash.session.opened`, `cash.session.closed`, `cash.session.validated` (extensibles aux lots suivants).

## Règles

Voir `docs/REGLES.md` section INT (R-INT-*).
