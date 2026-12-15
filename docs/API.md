# API REST KORI v1

Base : `/api/v1` · Authentification : Bearer Sanctum (jeton par appareil) · Entreprises : en-tête `X-Company: <uuid>`.

## Principes (R-API-*)

| Règle | Contenu |
|---|---|
| R-API-01 | Mêmes Actions, règles métier et Policies que le web |
| R-API-02 | Un jeton par appareil ; liste / révocation ; TTL 90 jours (`config('kori.api.token_ttl_days')`) |
| R-API-03 | Opérations sensibles : en-tête `Idempotency-Key` (8–100 car.) |
| R-API-04 | `X-Company` ; membership inactive → 404 |

## Auth

| Méthode | Chemin | Description |
|---|---|---|
| POST | `/api/v1/auth/token` | Connexion (email, password, device_id, device_name, platform?) |
| GET | `/api/v1/auth/me` | Utilisateur + entreprises |
| DELETE | `/api/v1/auth/token` | Révocation du jeton courant |
| GET | `/api/v1/auth/devices` | Appareils |
| DELETE | `/api/v1/auth/devices/{uuid}` | Révoquer un appareil |

## Métier (extrait)

Caisses, sessions, entreprise, tableau de bord, terminaux : voir les fichiers `app/Modules/*/api.php`.  
Prérequis offre : feature `api` (middleware `plan.feature:api`).

## Erreurs

JSON `{ "message": "…", "code": "…", "errors": {…}? }` (voir `ApiExceptionRenderer`).

## OpenAPI

`GET /api/v1/openapi.json` sert `docs/openapi.json` s’il est présent (génération : `scripts/openapi.mjs` si fourni).

## Terminal POS

Routes `/api/v1/terminal/*` : jeton capacité `terminal` uniquement (R-POS-02) ; refusés sur les routes utilisateur.
