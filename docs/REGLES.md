# Règles métier KORI

Chaque règle porte un identifiant stable `R-<DOMAINE>-<nn>`. Elle est référencée
dans le code (commentaire) et couverte par au moins un test. Une règle ne se
supprime pas : elle se marque **abrogée** avec la date et le lot.

## Généraux (GEN)

- **R-GEN-01** — L'interface, les messages de validation et d'erreur sont en français.
- **R-GEN-02** — Les montants sont stockés en entiers dans l'unité mineure de la
  devise (XOF, XAF, GNF, KMF : 0 décimale ; CDF : 2 décimales). Aucun calcul en virgule flottante.
- **R-GEN-03** — Un montant saisi est positif ou nul et ne dépasse pas 999 999 999 999 unités mineures.
- **R-GEN-04** — Les dates sont stockées en UTC et affichées dans le fuseau de l'entreprise
  (par défaut `Africa/Abidjan`).

## Entreprises et isolation (ENT)

- **R-ENT-01** — Toute donnée métier appartient à exactement une entreprise.
  Un utilisateur ne voit et ne modifie que les données de l'entreprise active.
- **R-ENT-02** — Une ressource d'une autre entreprise est introuvable (HTTP 404), jamais « interdite ».
- **R-ENT-03** — Le pays de l'entreprise appartient à l'espace OHADA (17 États).
  La devise par défaut découle du pays (UEMOA → XOF, CEMAC → XAF, Guinée → GNF,
  Comores → KMF, RD Congo → CDF).
- **R-ENT-04** — La devise de l'entreprise n'est plus modifiable dès qu'une session de caisse existe.
- **R-ENT-05** — L'inscription crée l'utilisateur et son entreprise ; il en devient propriétaire.
- **R-ENT-06** — Un utilisateur ne peut activer qu'une entreprise dont il est membre actif.

## Membres et rôles (ROL)

- **R-ROL-01** — Rôles : propriétaire, administrateur, gestionnaire, caissier, comptable.
- **R-ROL-02** — Matrice des permissions :

| Permission | Propriétaire | Administrateur | Gestionnaire | Caissier | Comptable |
|---|:-:|:-:|:-:|:-:|:-:|
| Paramètres entreprise | ✔ | ✔ | | | |
| Voir les membres | ✔ | ✔ | ✔ | | |
| Gérer les membres | ✔ | ✔ | | | |
| Voir les caisses | ✔ | ✔ | ✔ | ✔ (affectées) | ✔ |
| Gérer les caisses | ✔ | ✔ | ✔ | | |
| Ouvrir / clôturer une session | ✔ | ✔ | ✔ | ✔ (affectées) | |
| Valider une session | ✔ | ✔ | ✔ | | ✔ |
| Voir les mouvements | ✔ | ✔ | ✔ | ✔ (affectées) | ✔ |
| Saisir un mouvement | ✔ | ✔ | ✔ | ✔ (affectées) | |
| Gérer catégories / tiers | ✔ | ✔ | ✔ | | |
| Contre-passer un mouvement | ✔ | ✔ | ✔ | ✔ (affectées) | |
| Voir les demandes de dépenses | ✔ | ✔ | ✔ | ✔ | ✔ |
| Soumettre une demande de dépense | ✔ | ✔ | ✔ | ✔ | |
| Valider / refuser une demande | ✔ | ✔ | ✔ | | ✔ |
| Valider niveau senior (≥ seuil 1) | ✔ | ✔ | | | |
| Exécuter un décaissement approuvé | ✔ | ✔ | ✔ | | ✔ |
| Journal d'audit | ✔ | ✔ | | | ✔ |

- **R-ROL-03** — Seul un propriétaire peut attribuer ou retirer le rôle propriétaire.
- **R-ROL-04** — Une entreprise conserve toujours au moins un propriétaire actif.
- **R-ROL-05** — Un utilisateur ne peut ni modifier son propre rôle ni se désactiver.
- **R-ROL-06** — Un membre désactivé ne peut plus accéder à l'entreprise ; ses sessions passées sont conservées.

## Caisses (CAI)

- **R-CAI-01** — Le code d'une caisse est unique dans l'entreprise (lettres majuscules, chiffres, tirets ; 2 à 20 caractères).
- **R-CAI-02** — Chaque caisse porte un compte de trésorerie SYSCOHADA de la classe 57
  (`57` suivi de 0 à 6 chiffres ; par défaut `571`).
- **R-CAI-03** — Une caisse désactivée ne peut pas être ouverte, ni recevoir de mouvement
  (espèces, Mobile Money ou banque), ni participer à un transfert.
- **R-CAI-04** — Une caisse ayant une session ouverte ne peut pas être désactivée.
- **R-CAI-05** — Un caissier n'agit que sur les caisses auxquelles il est affecté.
  Seuls des membres actifs de l'entreprise peuvent être affectés.
- **R-CAI-06** — Une caisse ayant un historique de sessions n'est pas supprimable (seulement désactivable).

## Sessions de caisse (SES)

- **R-SES-01** — Une caisse a au plus une session ouverte à la fois (garanti en base par un index unique partiel).
- **R-SES-02** — L'ouverture exige le comptage du fonds de caisse. Le montant peut être
  saisi directement ou calculé par billetage ; si un billetage est fourni, le total doit lui correspondre.
- **R-SES-03** — Écart d'ouverture = fonds compté − montant compté à la clôture de la
  session précédente. Un écart non nul exige une justification (≥ 5 caractères).
- **R-SES-04** — Solde théorique de clôture = fonds d'ouverture + flux de la session
  (fournis par les `CashBalanceProvider` ; nuls au LOT 01).
- **R-SES-05** — Écart de clôture = montant compté − solde théorique. Un écart non nul
  exige une justification (≥ 5 caractères).
- **R-SES-06** — Seul l'utilisateur ayant ouvert la session, ou un gestionnaire / administrateur /
  propriétaire, peut la clôturer.
- **R-SES-07** — La validation est faite par un utilisateur habilité **différent** de celui
  qui a clôturé (séparation des tâches). Exception : une entreprise à membre unique.
- **R-SES-08** — Une session validée est immuable.
- **R-SES-09** — États : `ouverte` → `clôturée` → `validée`. Aucune autre transition.
- **R-SES-10** — Une ouverture porte une référence client facultative (`client_reference`, UUID) ;
  une seconde requête avec la même référence renvoie la session existante (idempotence, préparation hors connexion).
- **R-SES-11** — Billetage : coupures autorisées selon la devise ; quantités entières de 0 à 100 000.

## Clôtures enrichies (CLO) — LOT 03

- **R-CLO-01** — À la clôture, le solde théorique détaille : solde initial (fonds d'ouverture),
  entrées espèces, sorties espèces, puis solde théorique = initial + entrées − sorties
  (via `DetailedCashFlowProvider` / `CashBalanceProvider`).
- **R-CLO-02** — Écart de clôture = montant physique compté (billetage multi-devise) − solde
  théorique. Un écart non nul (+ ou −) exige une justification (≥ 5 caractères) ; la validation
  reste séparée (R-SES-07) et l'historique des sessions reste consultable.
- **R-CLO-03** — Rapport X : état intermédiaire d'une session ouverte, sans effet sur la session.
  Rapport Z : état de clôture d'une session clôturée ou validée. Exports PDF et Excel (SpreadsheetML)
  réservés aux rôles ayant `reports.export`.
- **R-CLO-04** — Le rapprochement par moyen de paiement (espèces, Mobile Money, banque) présente
  entrées, sorties et net pour chaque moyen journalisé sur la session.
- **R-CLO-05** — Le report du fonds est le montant compté à la clôture ; il sert de référence
  d'ouverture de la session suivante (R-SES-03). Sur une session ouverte, le report prévisionnel
  égale le solde théorique.

## Mouvements de caisse (MOV) — LOT 02

- **R-MOV-01** — Un mouvement en espèces n'est possible que sur une session de caisse **ouverte**.
  Mobile Money et banque peuvent être journalisés hors solde de session.
- **R-MOV-02** — Montant strictement positif, en unités mineures (`bigint`), devise de la caisse.
  Libellé obligatoire (≥ 2 caractères).
- **R-MOV-03** — Moyens : `espèces`, `mobile_money`, `banque`. Seules les **espèces** alimentent
  le `CashBalanceProvider` du solde théorique de session (R-SES-04).
- **R-MOV-04** — Le solde espèces théorique d'une session ne peut pas devenir négatif.
- **R-MOV-05** — L'annulation d'un mouvement se fait exclusivement par **contre-passation**
  (écriture inverse) ; aucune suppression. La contre-passation espèces est soumise aux mêmes
  contrôles de solde et de plafond (R-MOV-04, R-MOV-10).
- **R-MOV-06** — Aucun mouvement espèces ni contre-passation espèces sur une session clôturée
  ou validée (R-SES-08). Les mouvements Mobile Money / banque (et leur contre-passation) restent
  possibles hors session ouverte.
- **R-MOV-07** — Les catégories de mouvements appartiennent à l'entreprise ; code unique ;
  sens `encaissement`, `décaissement` ou `les deux`.
- **R-MOV-08** — Les tiers (client, fournisseur, autre) appartiennent à l'entreprise.
- **R-MOV-09** — Une pièce justificative facultative (PDF/image, ≤ 5 Mo) peut être jointe au mouvement.
- **R-MOV-10** — Une caisse peut porter un plafond espèces et un seuil d'alerte ; le plafond bloque
  l'encaissement qui le dépasserait.
- **R-MOV-11** — Un transfert d'espèces entre deux caisses de la même entreprise exige une session
  ouverte sur chacune et crée un décaissement source + un encaissement destination liés.
  La contre-passation d'une jambe annule atomiquement les deux jambes ; la contre-passation
  unitaire d'une seule jambe est interdite.
- **R-MOV-12** — Toute saisie, contre-passation et transfert est journalisée (audit).

## GED justificatifs (GED) — LOT 04

- **R-GED-01** — Chaque justificatif de dépense est stocké hors web root, rattaché à l'entreprise, avec nom
  d'origine, type MIME, taille et empreinte SHA-256 calculée à l'import.
- **R-GED-02** — L'empreinte est revérifiée au téléchargement ; une altération refuse le fichier (HTTP 409).
- **R-GED-03** — Si le paramètre entreprise l'exige, une demande ne peut pas être soumise sans au moins un
  justificatif. Les justificatifs d'une demande soumise ne sont pas supprimables.

## Workflow dépenses (WF) — LOT 04

- **R-WF-01** — Les seuils de validation (`tier_one_threshold`, `tier_two_threshold`) sont configurables par
  entreprise, en unités mineures (ex. recette : 10 000 et 100 000 FCFA).
- **R-WF-02** — Séparation des responsabilités : le demandeur ne peut pas valider ni refuser sa propre demande
  lorsque l'option est active (sauf entreprise à membre unique). Un montant ≥ seuil 2 exige deux validateurs
  distincts ; entre seuil 1 et seuil 2, seul un administrateur ou propriétaire peut valider.
- **R-WF-03** — Alias documentaire de l'interdiction d'auto-approbation (même règle que R-WF-02).
- **R-WF-04** — États : `brouillon` → `soumise` → (`en attente 2e validation`) → `approuvée` / `refusée` → `exécutée`.
  Seul un brouillon est modifiable ; une demande exécutée est liée à un mouvement de caisse.
- **R-WF-05** — Libellé et montant obligatoires ; montants entiers positifs (R-GEN-02).
- **R-WF-06** — Seul le demandeur peut soumettre son brouillon.
- **R-WF-07** — Un refus exige un motif d'au moins 5 caractères.

## Audit (AUD)

- **R-AUD-01** — Sont journalisés : connexion, inscription, modifications de l'entreprise,
  des membres, des caisses, toutes les transitions de session, les mouvements de caisse (LOT 02) et le
  workflow des dépenses (LOT 04).
- **R-AUD-02** — Une entrée d'audit contient : entreprise, auteur, action, objet, valeurs
  avant/après utiles, adresse IP, date. Elle n'est jamais modifiée ni supprimée par l'application.

## Abonnements et plateforme (ABO, PLA) — LOT 01.2

- **R-ABO-01** — Une entreprise a au plus un abonnement courant (essai, actif, impayé ou suspendu), garanti en base.
- **R-ABO-02** — L'inscription démarre une période d'essai sur l'offre par défaut (paramétrable par le Super Admin).
- **R-ABO-03** — Les limites de l'offre (utilisateurs, caisses, établissements, stockage) sont contrôlées
  à la création ; une limite vide signifie « illimité ». Les invitations en attente comptent comme utilisateurs.
  Sans abonnement, les limites de l'offre par défaut s'appliquent.
- **R-ABO-04** — Les fonctionnalités (API, hors connexion, rapports avancés) dépendent de l'offre.
- **R-ABO-05** — Une entreprise suspendue n'accède plus à ses données (web et API) ; ses données sont conservées.
  Seuls le profil et le changement d'entreprise restent accessibles.
- **R-ABO-06** — Fin d'essai ou de période sans renouvellement : abonnement « expiré » ; après le délai de
  grâce paramétrable, l'abonnement et l'entreprise sont suspendus automatiquement. *(Durées : décision métier.)*
- **R-ABO-07** — Les paiements des abonnements KORI sont stockés à part et n'ont aucun lien avec les
  caisses et opérations financières des clients. Aucun prestataire de paiement n'est connecté au LOT 01.2.
- **R-ABO-08** — Un tarif non renseigné s'affiche « Tarif à définir » ; aucun tarif n'est fixé sans validation métier.
- **R-PLA-01** — L'espace `/super-admin` est réservé aux comptes « administrateur plateforme » ; il exige
  une double authentification (TOTP) et une reconfirmation du mot de passe toutes les 15 minutes.
- **R-PLA-02** — Le Super Admin voit des compteurs (entreprises, utilisateurs, caisses, sessions) mais
  jamais les montants, écarts, justificatifs ni le détail des sessions des clients.
- **R-PLA-03** — Toute action du Super Admin est journalisée dans le journal de la plateforme.
- **R-PLA-04** — Les statistiques affichées sont réelles ; une fonctionnalité non développée affiche un état vide explicite.

## Messagerie (MSG) — LOT 01.2

- **R-MSG-01** — Les e-mails partent par file d'attente (3 tentatives au plus) ; chaque envoi est historisé
  (type, destinataire, statut, horodatage, erreur nettoyée) sans contenu, jeton ni mot de passe.
- **R-MSG-02** — Un même événement n'envoie qu'une fois le même e-mail au même destinataire (clé de dédoublonnage).
- **R-MSG-03** — Le mode « bac à sable » est actif par défaut hors production : aucun envoi externe
  (Mailpit ou journal).
- **R-MSG-04** — Les identifiants SMTP sont chiffrés en base et ne sont jamais renvoyés (frontend, API, logs).
- **R-MSG-05** — Les e-mails de sécurité (vérification, réinitialisation, invitation, changement de mot de passe)
  ne sont pas désactivables ; les notifications de caisse le sont par utilisateur et par entreprise.
- **R-MSG-06** — L'historique d'une entreprise n'est visible que par elle ; le Super Admin voit l'historique global.
- **R-MSG-07** — Les campagnes marketing (MailerLite) sont séparées des e-mails transactionnels et exigent
  un consentement explicite, révocable.
- **R-MSG-08** — Les alertes équipe (inscription entreprise, contact, démo, devis, partenariat, souscription,
  rappel, justificatif de paiement, changement d'offre) partent vers les destinataires Super Admin
  `admin` / `commercial` / `support` (UI `/super-admin/emails`, toggles par événement). Compatibilité :
  si `commercial` est vide, héritage de `leads_notify_email` (CMS). Les tests SMTP hors bac à sable
  exigent une adresse dans `test_allowlist`. Configuration SMTP : UI `/super-admin/emails` ou
  CLI `kori:mail:configure|test|diagnose` — mot de passe jamais en argument CLI. Parcours CRM
  souscription : soumission → accusé prospect → validation manuelle → activation (`/super-admin/site/souscriptions`).

## API (API) — LOT 01.2

- **R-API-01** — L'API v1 applique exactement les mêmes actions, règles métier et autorisations que le web.
- **R-API-02** — Un jeton par appareil ; l'utilisateur peut lister et révoquer ses appareils ; un jeton expire après 90 jours.
- **R-API-03** — Les opérations sensibles acceptent l'en-tête `Idempotency-Key` : une même clé rejoue la même réponse.
- **R-API-04** — L'entreprise ciblée est fournie par l'en-tête `X-Company` ; une entreprise dont l'utilisateur
  n'est pas membre actif donne 404.

## Hors connexion (OFF) — LOT 01.2

- **R-OFF-01** — Aucune donnée financière, pièce justificative ou information d'authentification n'est mise
  en cache par le service worker ; seuls les fichiers statiques et la page hors connexion le sont.
- **R-OFF-02** — Aucun mouvement financier (ouverture, clôture, validation) n'est possible hors connexion
  tant que la synchronisation et le contrôle des soldes ne sont pas validés (LOT 11).

## Exports (EXP) — LOT 01.2

- **R-EXP-01** — Le journal des sessions s'exporte en CSV (séparateur « ; », UTF-8 avec BOM) pour les
  propriétaires, administrateurs et comptables, limité à l'entreprise active.

## Matériel POS (POS) — LOT 01.2 (fondations)

- **R-POS-01** — Un terminal de caisse appartient à une seule entreprise ; il compte dans la limite
  « terminaux » de l'offre tant qu'il n'est pas révoqué. Seuls propriétaires, administrateurs et
  gestionnaires gèrent les terminaux (permission `terminals.manage`).
- **R-POS-02** — Un terminal s'active par un code temporaire à usage unique (8 caractères, valable
  30 minutes, stocké haché). L'appairage délivre un jeton dédié (capacité « terminal ») qui n'ouvre que
  les routes `/api/v1/terminal/*` ; un jeton de terminal est refusé sur les routes utilisateurs.
- **R-POS-03** — La révocation (perte, vol, remplacement) est immédiate et définitive : jeton supprimé,
  motif obligatoire, événement historisé. Un terminal révoqué ne peut pas être réactivé.
- **R-POS-04** — Toute ouverture du tiroir-caisse est historisée (utilisateur, caisse, session, terminal,
  motif, résultat), y compris les échecs. L'ouverture manuelle exige la permission `drawer.open_manual`
  et une justification d'au moins 5 caractères. L'historique est en ajout seul.
- **R-POS-05** — Le tiroir ne s'ouvre jamais lors d'une réimpression (mention « DUPLICATA »), ni pour un
  paiement électronique seul. Un résultat matériel incertain n'est jamais rejoué automatiquement.
- **R-POS-06** — Un paiement électronique n'est considéré confirmé que sur validation fiable du
  prestataire ; aucune donnée bancaire sensible ni code PIN n'est stocké. Aucun prestataire réel n'est
  connecté au LOT 01.2 : le terminal de paiement simulé est interdit en production.
- **R-POS-07** — Le simulateur matériel utilise les mêmes interfaces que les pilotes réels ; il est
  indisponible en production. Aucune compatibilité matérielle n'est déclarée sans test physique.
- **R-POS-08** — Rapport X : état intermédiaire d'une session ouverte, sans effet. Rapport Z : état de
  clôture d'une session clôturée ou validée. Les deux sont imprimables (58/80 mm) et réimprimables en
  DUPLICATA avec la permission `ticket.reprint`.

## Intégrations (INT) — LOT 01.2

- **R-INT-01** — Une intégration appartient à une seule entreprise ; seuls les propriétaires et
  administrateurs la gèrent (`company.manage`). Le secret est chiffré et affiché une seule fois.
- **R-INT-02** — Chaque livraison est signée HMAC-SHA256 (`X-Kori-Signature: t=<unix>,v1=<hex>`).
- **R-INT-03** — Les livraisons sont journalisées (événement, statut, code HTTP, erreur nettoyée) ;
  les tests automatisés n'effectuent pas d'appel HTTP externe.
- **R-INT-04** — Les dépôts partenaires (Ecom-TRANS, restogest, etc.) ne sont jamais modifiés depuis KORI.

## Site commercial (MKT) — LOT 01.4

- **R-MKT-01** — Le site public (`/`, pages marketing) est séparé de l'app client et du Super Admin.
  `/connexion` et `/inscription` restent les entrées d'authentification ; un utilisateur connecté
  qui ouvre `/` est renvoyé vers le tableau de bord.
- **R-MKT-02** — Le CMS Super Admin (`/super-admin/site/*`) gère brouillon, aperçu et publication
  des pages, FAQ, SEO et médias ; toute action est journalisée (R-PLA-03). Les médias sont stockés
  hors web root public et téléchargeables uniquement par un administrateur plateforme authentifié.
- **R-MKT-03** — Aucun témoignage, statistique ou compatibilité matérielle inventés. Les
  fonctionnalités non livrées sont marquées « À venir ». Aucune compatibilité POS physique n'est
  déclarée sans validation terrain (R-POS-07).
- **R-MKT-04** — Les tarifs publics sont lus depuis les offres Super Admin (`is_active` + `is_public`) ;
  un tarif absent s'affiche « Tarif à définir » (R-ABO-08). Le seed n'écrase jamais une offre existante.
- **R-MKT-05** — Les formulaires contact / démo / devis / partenariat créent un lead, sont limités
  en débit, et notifient l'équipe via le canal mail sandbox (Mailpit en staging).
- **R-MKT-06** — Le parcours de souscription compte 9 étapes et n'effectue aucun paiement réel
  (R-ABO-07) ; il enregistre une intention traitée hors ligne.
- **R-MKT-07** — Hors production : `robots.txt` interdit l'indexation et les pages exposent
  `noindex`. En production : sitemap.xml + robots Allow (hors `/super-admin`).
- **R-MKT-08** — L'élévation Super Admin reste exclusive à `php artisan kori:platform-admin` ;
  aucune route publique ne permet de s'auto-promouvoir.

## Ventes et facturation (LOT 04)

- **R-SAL-01** — Une vente comporte au moins une ligne avec libellé, quantité ≥ 1 et prix unitaire
  positif en unités mineures (R-GEN-02). Le total est la somme des lignes (hors taxes LOT suivant).
- **R-SAL-02** — Les ventes appartiennent à l'entreprise (`company_id`) ; aucune fuite inter-entreprises
  (R-ENT-01, R-ENT-02).
- **R-SAL-03** — À la finalisation, un numéro chronologique continu `VTE-AAAA-NNNNNN` est attribué
  par entreprise et année civile ; il ne peut plus être réattribué.
- **R-SAL-04** — Une vente finalisée est immuable (lignes, montant, numéro). Seul le brouillon est
  modifiable.
- **R-SAL-05** — Un encaissement espèces à la finalisation exige une caisse avec session ouverte et
  crée un mouvement d'encaissement lié (R-MOV-01).
