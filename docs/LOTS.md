# Roadmap KORI — 13 lots

Chaque lot est livré, vérifié (`make verify`) et **validé par le propriétaire
du produit** avant le démarrage du suivant. Les scénarios détaillés sont dans
`contracts/scenarios.json`, les règles dans `docs/REGLES.md`.

| Lot | Titre | Dépend de | Statut |
|---|---|---|---|
| 01 (01.1) | Socle technique, caisses et sessions | — | Vert en CI ; recette VPS à exécuter |
| 01.2 | Plateforme SaaS, API, SMTP, PWA prep, POS, intégrations | 01 | Socle consolidé (`lot-01.2`) |
| 01.3 | Refonte UI/UX émeraude · KORI CAISSE | 01.2 | Livré (design system) |
| 01.4 | Site commercial (landing, CMS, souscription) | 01.2 / 01.3 | En cours (`lot-01.4-landing-page`) |
| 02 | Mouvements de caisse et brouillard | 01 | En cours (`lot-02-mouvements`) |
| 03 | Clôtures enrichies (X/Z, écarts, report fonds) | 01, 02 | En cours (`lot-03-clotures`) |
| 03.b | Référentiels commerciaux (tiers, articles, taxes) | 01 | À faire (reporté) |
| 04 | Ventes, facturation et encaissements | 02, 03 | À faire |
| 05 | Achats, dépenses et décaissements | 02, 03 | À faire |
| 06 | Gestion des stocks | 03, 04, 05 | À faire |
| 07 | Mobile Money | 02, 04 | À faire |
| 08 | Banque, transferts de fonds et rapprochements | 02, 07 | À faire |
| 09 | Comptabilité SYSCOHADA (écritures, journaux, grand livre) | 02, 04, 05, 08 | À faire |
| 10 | États financiers SYSCOHADA, fiscalité et reporting | 09 | À faire |
| 11 | Fonctionnement hors connexion (PWA, synchronisation) | 02, 04 | À faire |
| 12 | Multi-sites, administration SaaS et abonnements | 01 | À faire |
| 13 | Durcissement, conformité et mise en production | tous | À faire |

---

## LOT 01 — Socle technique, caisses et sessions

**Objectif.** Poser une base modulaire, sécurisée, multi-entreprises, testée
automatiquement, et livrer la gestion des caisses et des sessions de caisse.

**Périmètre**
- Stack Laravel 13, Vue 3 + TypeScript, Inertia, Tailwind CSS 4, PostgreSQL 16, Docker, Playwright.
- Architecture modulaire (`app/Modules/*`), registre des modules (`config/kori.php`).
- Authentification : inscription (création de l'entreprise), connexion, déconnexion,
  mot de passe oublié, réinitialisation, profil, changement de mot de passe.
- Multi-entreprises : un utilisateur peut appartenir à plusieurs entreprises,
  isolation stricte par `company_id`, changement d'entreprise active.
- Paramètres de l'entreprise : raison sociale, pays OHADA, devise, RCCM, NIF/IFU, adresse.
- Membres et rôles : propriétaire, administrateur, gestionnaire, caissier, comptable ;
  ajout, changement de rôle, désactivation.
- Caisses : création, modification, activation/désactivation, compte SYSCOHADA
  de trésorerie (classe 57), affectation des caissiers.
- Sessions de caisse : ouverture avec comptage (billetage FCFA facultatif),
  écart d'ouverture, clôture avec comptage, solde théorique, écart de clôture
  justifié, validation par un responsable distinct du caissier, verrouillage.
- Journal d'audit consultable.
- Tableau de bord.
- Boucles LOOP 1/2/3, Makefile + PowerShell, GitHub Actions.

**Hors périmètre** : mouvements de caisse (LOT 02), impressions PDF, e-mails transactionnels réels.

**Critères d'acceptation**
- Tous les scénarios `SC-01-*` couverts par des tests automatisés verts.
- `make verify` vert sur PostgreSQL.
- Aucune fuite de données entre entreprises (tests d'isolation).
- Interface intégralement en français, utilisable sur mobile (360 px) et desktop.

**Préparation des lots futurs (anticipée dès le LOT 01)**
- `Money` / `Currency` multi-devises OHADA (XOF, XAF, GNF, KMF, CDF).
- Contrat `CashBalanceProvider` : le solde théorique d'une session sera enrichi
  par les mouvements (LOT 02), ventes (LOT 04), Mobile Money (LOT 07).
- Événements de domaine `CashSessionOpened`, `CashSessionClosed`, `CashSessionValidated`
  consommables par la comptabilité (LOT 09).
- Colonnes `uuid` sur les entités synchronisables et clé d'idempotence
  `client_reference` sur l'ouverture de session (LOT 11 hors connexion).
- Compte comptable SYSCOHADA porté par chaque caisse (LOT 09).
- Registre de modules activables par configuration (LOT 12 : par abonnement).

---

## LOT 01.2 — Plateforme SaaS, API, messagerie, mobile prep, POS, intégrations

**Objectif.** Anticiper les fondations plateforme (souvent placées aux lots 11–13) **sans**
démarrer le métier LOT 02 : Super Admin, abonnements/limites, API REST, SMTP architecture,
PWA/Capacitor-ready, POS simulateurs, contrats d'intégration.

**Périmètre**
- Super Admin `/super-admin` + TOTP (module `Platform`).
- Offres / abonnements / limites (module `Billing`) — pas de PSP réel.
- API `/api/v1` Sanctum, idempotence, mêmes Actions que le web.
- Messagerie transactionnelle + sandbox SMTP (module `Messaging`).
- PWA minimale (manifest, SW statique, offline.html) + `capacitor.config.json`.
- Fondations POS + simulateurs (module `Hardware`) — sans compatibilité hardware réelle.
- Intégrations webhooks signés `/admin/integrations` (module `Integrations`) — sans modifier les autres dépôts.

**Hors périmètre** : mouvements de caisse (02), sync hors ligne complète (11), multi-sites avancé (12), SMTP production / durcissement (13).

**Docs** : `docs/API.md`, `SAAS.md`, `SMTP.md`, `POS_HARDWARE.md`, `MOBILE.md`, `INTEGRATIONS.md`, `AGENTS.md`.

---

## LOT 01.4 — Site commercial KORI CAISSE

**Objectif.** Une seule app Laravel, trois espaces : site public, app client, Super Admin.
Livrer la landing SaaS, le CMS `/super-admin/site/*`, le parcours de souscription (9 étapes
sans paiement réel), les formulaires leads et le SEO préprod.

**Périmètre**
- Routes publiques : `/`, `/fonctionnalites`, `/tarifs`, `/solutions`, `/integrations`,
  `/materiel`, `/demo`, `/a-propos`, `/contact`, `/faq`, pages légales ; auth conservée
  (`/connexion`, `/inscription`).
- Design émeraude LOT 01.3 ; UI 100 % FR ; pas de témoignages/stats inventés ; « À venir »
  explicite ; POS sans compatibilité physique non vérifiée.
- Tarifs depuis offres Super Admin (R-ABO-08) — seed draft FAQ/légal, jamais d'écrasement d'offres.
- CMS : brouillon / aperçu / publication, médias sécurisés, FAQ, SEO, demandes démo.
- Souscription 9 étapes + contact/démo/devis/partenariat → Mailpit staging.
- `robots.txt` noindex hors prod, `sitemap.xml`, `make verify-marketing` (LOOP 10).

**Hors périmètre** : paiement réel, LOT 02, merge `main`, production.

**Scénarios** : `SC-14-01` … `SC-14-03`. **Règles** : `R-MKT-01` … `R-MKT-08`.

---

## LOT 02 — Mouvements de caisse et brouillard
- Encaissements et décaissements manuels dans une session ouverte, catégories
  de mouvements, motifs, pièces justificatives (upload), annulation par contre-passation.
- Solde théorique en temps réel (implémentation du `CashBalanceProvider`).
- Brouillard de caisse journalier, export CSV/PDF.
- Plafonds de caisse et seuil d'alerte, interdiction du solde négatif.
- Transferts entre caisses de la même entreprise.

## LOT 03 — Clôtures de caisse (enrichies)

> Note roadmap historique : « référentiels commerciaux » est reporté ; le LOT 03 livré ici
> couvre les **clôtures** (autorisé mission autonome). Les référentiels suivront sous un lot dédié.

- Billetage multi-devise, solde initial / entrées / sorties espèces, théorique vs physique, écarts +/−.
- Justification d'écart, validation séparée (R-SES-07), historique des sessions.
- Rapports X et Z, export PDF / Excel.
- Report du fonds, rapprochement par moyen de paiement.
- Scénarios `SC-03-*`, règles `R-CLO-*`.

## LOT 03.b — Référentiels commerciaux (reporté)
- Clients et fournisseurs (tiers), comptes collectifs SYSCOHADA (411, 401).
- Articles et services, unités, catégories, prix de vente, codes-barres.
- Taxes (TVA par pays, AIB/précompte selon pays), paramétrage fiscal par entreprise.
- Import CSV.

## LOT 04 — Ventes, facturation et encaissements
- Point de vente (ticket rapide), devis, factures, avoirs, numérotation
  chronologique continue, mentions légales OHADA.
- Encaissement multi-moyens (espèces → session de caisse, Mobile Money, carte, chèque).
- Reçus imprimables (ticket 58/80 mm et A4 PDF), créances clients.

## LOT 05 — Achats, dépenses et décaissements
- Bons de commande, réception, factures fournisseurs, dettes.
- Notes de frais et dépenses courantes avec workflow d'approbation.
- Décaissements liés à la caisse ou à la banque.

## LOT 06 — Gestion des stocks
- Dépôts/magasins, mouvements de stock liés aux ventes et achats.
- Inventaires, ajustements, valorisation au CMUP, alertes de rupture.

## LOT 07 — Mobile Money
- Comptes Mobile Money (Orange Money, Wave, MTN MoMo, Moov Money…) comme
  comptes de trésorerie distincts.
- Saisie manuelle puis intégration API/webhooks des opérateurs, frais opérateurs.
- Rapprochement des transactions, gestion des statuts (en attente, confirmé, échoué).

## LOT 08 — Banque, transferts de fonds et rapprochements
- Comptes bancaires (classe 52), versements caisse → banque via compte 585
  « Virements de fonds », retraits.
- Import de relevés, rapprochement bancaire.

## LOT 09 — Comptabilité SYSCOHADA
- Plan comptable SYSCOHADA révisé (2017) paramétrable, journaux (caisse, banque,
  ventes, achats, OD), exercices et périodes.
- Génération automatique des écritures depuis les événements de domaine.
- Grand livre, balance, lettrage, clôture de période.

## LOT 10 — États financiers, fiscalité et reporting
- Bilan, compte de résultat, tableau des flux de trésorerie (système normal),
  système minimal de trésorerie (SMT) pour les très petites entités.
- Déclarations de TVA, exports (Excel, PDF, FEC-like), tableaux de bord analytiques.

## LOT 11 — Fonctionnement hors connexion
- PWA installable, service worker, stockage IndexedDB.
- File d'opérations hors ligne avec clés d'idempotence, synchronisation,
  résolution des conflits, indicateur réseau.

## LOT 12 — Multi-sites, administration SaaS et abonnements
- Sites/succursales, rattachement des caisses, droits par site.
- Back-office plateforme, plans d'abonnement, activation des modules par plan,
  facturation de la plateforme (dont Mobile Money).

## LOT 13 — Durcissement et mise en production
- Audit de sécurité (OWASP), 2FA, politique de mots de passe, limitation de débit.
- Performances (index, cache, files), sauvegardes chiffrées, observabilité.
- Conformité données personnelles (lois nationales, ex. Sénégal 2008-12, Côte d'Ivoire 2013-450).
- Déploiement (images Docker de production, migrations sans interruption).
