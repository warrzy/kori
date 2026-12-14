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
| Journal d'audit | ✔ | ✔ | | | ✔ |

- **R-ROL-03** — Seul un propriétaire peut attribuer ou retirer le rôle propriétaire.
- **R-ROL-04** — Une entreprise conserve toujours au moins un propriétaire actif.
- **R-ROL-05** — Un utilisateur ne peut ni modifier son propre rôle ni se désactiver.
- **R-ROL-06** — Un membre désactivé ne peut plus accéder à l'entreprise ; ses sessions passées sont conservées.

## Caisses (CAI)

- **R-CAI-01** — Le code d'une caisse est unique dans l'entreprise (lettres majuscules, chiffres, tirets ; 2 à 20 caractères).
- **R-CAI-02** — Chaque caisse porte un compte de trésorerie SYSCOHADA de la classe 57
  (`57` suivi de 0 à 6 chiffres ; par défaut `571`).
- **R-CAI-03** — Une caisse désactivée ne peut pas être ouverte.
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

## Audit (AUD)

- **R-AUD-01** — Sont journalisés : connexion, inscription, modifications de l'entreprise,
  des membres, des caisses, et toutes les transitions de session.
- **R-AUD-02** — Une entrée d'audit contient : entreprise, auteur, action, objet, valeurs
  avant/après utiles, adresse IP, date. Elle n'est jamais modifiée ni supprimée par l'application.
