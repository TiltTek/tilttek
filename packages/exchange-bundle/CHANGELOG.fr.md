<!-- phil-dev source-sha256=c9884640daebe0ea4a40480f3185d7f67b491bdde8b589463ce50d2df6600a07 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/exchange-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.4.0-alpha.

**À la mise à niveau** : sur MySQL et MariaDB, exécutez la migration que le prochain `doctrine:migrations:diff` écrit,
qui amène les identifiants et les codes à `utf8mb4_bin` et garde chaque ligne. Elle s'arrête si une table contient deux
identifiants qui ne diffèrent que par des espaces finales. Voir [Mise à niveau depuis la
0.3](doc/fr/database.md#mise-à-niveau-depuis-la-03). Sur PostgreSQL, il n'y a rien à exécuter.

### Modifié

- Les dépendances de développement acceptent `phil/privacy-bundle` 0.7, la version mineure qu'ouvre sa branche
  principale, ainsi que 0.6.

### Sécurité

- Sur MySQL et MariaDB, les réservations, transferts et offres d'`ann` ne sont plus lus, comptés, exportés ou effacés
  comme ceux d'`Ann` ou d'`ánn`, et deux clés ou deux objets qui diffèrent par la casse ou les accents sont distincts :
  les tables prenaient la collation par défaut du serveur, qui ignore la casse et les accents.
  `ExchangeTables::configure()` prend la plateforme de la connexion, que l'écouteur de schéma donne.
- Sur MySQL et MariaDB, les réservations, transferts et offres de `ann` ne sont plus lus, comptés, exportés ni effacés
  comme ceux d'un membre dont l'identifiant ne diffère que par des espaces finales, que ces bases ignorent : les
  longueurs sont comparées aussi. L'offre qui retiendrait le second de deux objets de la sorte est refusée avec
  `ExchangeRefused`.
- Refuse `tilttek/points-bundle` avant la 0.4.0-alpha quand il est installé, où MySQL et MariaDB additionnaient les
  points de deux membres dont les identifiants diffèrent par la casse ou les accents ; les versions antérieures ne sont
  plus acceptées.

## 0.3.2-alpha - 2026-12-18

### Sécurité

- Refuse `symfony/form` avant la 8.2.2 quand il est installé : le paquet s'en sert à l'exécution quand l'application
  l'a, et les versions de sécurité de Symfony du 2026-12-16 corrigent les avis sur les versions antérieures, qui ne sont
  plus acceptées. Les avis corrigés : `symfony/form` `CVE-2026-151734` et `CVE-2026-149616`.

## 0.3.1-alpha - 2026-12-16

### Sécurité

- `DbalReservationStore::add()` compte les unités retenues par une lecture qui verrouille sur MySQL et MariaDB, une fois
  le verrou de la récompense pris : en `REPEATABLE READ`, la lecture simple voyait l'instantané de la première lecture
  de la transaction, ou d'une transaction englobante, et manquait une réservation écrite entre-temps ; deux
  réservations côte à côte pouvaient ainsi dépasser le stock ou la limite par membre (audit T-68).
- Exige `tilttek/exchange` 0.4.1-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.
- Exige `tilttek/points` 0.4.1-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus acceptées.

## 0.3.0-alpha - 2026-12-15

### Modifié

- Les cadeaux de `tilttek/exchange` : la table `tilttek_exchange_reservation` gagne la colonne `recipient`, qui peut
  être nulle, et son index ; la migration de l'application les ajoute. `DbalReservationStore` compte un cadeau comme
  celui de celui qui le reçoit, liste les cadeaux qu'un membre a reçus et écrit `erased:member` à la place de celui qui
  le reçoit quand il est effacé.
- Exige `tilttek/exchange` 0.4.0-alpha, publiée en même temps que cette version, dont elle suit les changements ; les
  versions antérieures ne sont plus acceptées.
- Accepte `tilttek/points` 0.4, la version mineure qu'ouvre sa branche principale, ainsi que 0.3.

## 0.2.0-alpha - 2026-12-11

### Modifié

- `LedgerPointsHold` remplace `SpendingPointsHold` sous l'alias `PointsHold` : les points d'une réservation sont une
  retenue du grand livre, capturée à la confirmation et libérée sinon, et `held()` les compte.
- La configuration vérifie qu'une durée dure à partir d'un instant fixe plutôt que de l'horloge du système, que
  phil/dev-tools 0.5 interdit hors d'une horloge PSR-20.
- Exige `tilttek/points` 0.3.0-alpha, publiée en même temps que cette version, pour ses retenues ; les versions
  antérieures ne sont plus acceptées.
- Exige `tilttek/exchange` 0.3.0-alpha, publiée en même temps que cette version, pour ses retenues ; les versions
  antérieures ne sont plus acceptées.
- Les dépendances de développement exigent `tilttek/points-bundle` 0.3, la version mineure de sa branche principale et
  aucune plus ancienne, pour `DbalLedger::held()`.
- L'alias de la branche `main` est `0.2.x-dev`, la version mineure qu'ouvrent ces changements, pour que les paquets qui
  exigent la 0.2 s'installent à côté de la branche principale.

## 0.1.3-alpha - 2026-12-01

### Modifié

- Les prérequis de développement acceptent `phil/privacy-bundle` 0.4, la version mineure de sa branche principale et
  aucune plus ancienne, pour que le paquet s'installe seul à côté de ce bundle.

### Sécurité

- Exige `tilttek/exchange` 0.2.2-alpha, qui écrit les points et la ligne du journal dans une même transaction et
  recompte l'allocation une fois les points déplacés ; les versions antérieures ne sont plus acceptées.

## 0.1.2-alpha - 2026-11-29

### Sécurité

- `OneConnectionPass` refuse de compiler un conteneur dont le registre des points est tenu sur une autre connexion que
  les échanges, ou en mémoire quand ceux-ci le sont en base de données, ainsi qu'un inventaire étiqueté
  `tilttek_exchange.connection` avec une autre connexion ou aucune : les étapes d'un échange ne sont validées ensemble
  que sur une seule connexion.
- `DbalOfferStore::lockProposer()` et la table `tilttek_exchange_proposer_lock`, une ligne par membre qui a fait une
  offre, nommée par un hachage SHA-256 de sa référence : une offre s'exécute dans une `DbalTransaction` qui met à jour
  la ligne de son auteur avant de compter ses offres contre l'allocation, de sorte que deux offres d'un même membre au
  même moment ne peuvent plus la franchir toutes les deux. La ligne est supprimée quand le membre est effacé ; une migration
  crée la table (`doctrine:migrations:diff`).
- `Redemptions` et `Transfers` reçoivent la `Transaction` : un transfert et sa ligne du journal, une réservation réglée
  et son remboursement, sont validés ensemble ou annulés ensemble.

### Modifié

- Les prérequis de développement acceptent `phil/privacy-bundle` 0.3, la version publiée le 2026-11-24, et aucune
  version antérieure, pour que le paquet s'installe seul à côté de la version publiée de ce bundle.

## 0.1.1-alpha - 2026-11-24

### Modifié

- Les prérequis de développement acceptent `phil/privacy-bundle` 0.2, sa dernière version mineure publiée, et aucune
  version antérieure, pour que le paquet s'installe seul à côté de la version publiée de ce bundle.
- Requiert la dernière version mineure de chaque dépendance : `doctrine/orm` 3.8, `doctrine/dbal` 4.6,
  `doctrine/doctrine-bundle` 3.4.

## 0.1.0-alpha - 2026-11-20

### Ajouté

- `ExchangeTables` et `ExchangeSchemaListener` : le catalogue, les réservations avec une ligne de verrou par récompense,
  le journal des transferts, les offres avec leurs objets et les retenues des objets offerts, ajoutés au schéma que
  l'ORM génère pour la connexion des échanges.
- `Rows` : l'insertion qui n'écrit rien quand sa clé est là — `ON CONFLICT DO NOTHING`, `INSERT IGNORE`,
  `INSERT OR IGNORE` — et les colonnes relues.
- `DbalCatalog`, `DbalReservationStore`, `DbalTransferLog`, `DbalOfferStore` et `DbalTransaction` : les stockages de
  `tilttek/exchange` sur une connexion DBAL, le stock compté sous la ligne de verrou de la récompense, les objets
  retenus par la clé primaire de leur table, et les étapes d'un échange en une seule transaction ; les moments dans des
  colonnes et des paramètres du type `datetime_utc_immutable`, enregistrés, comparés et relus en UTC ; testés sur
  SQLite, MySQL 8.4 et PostgreSQL 17. `DbalReservationStore::transition()` fait passer une réservation du statut où elle
  se trouve par une mise à jour qui le nomme — de `paying` à `reserved` une fois ses points payés, d'un statut ouvert à
  un statut réglé — ; `discard()` supprime une réservation en paiement, et `due()` renvoie les réservations en paiement
  et réservées qui ont dépassé leur durée de vie.
- La configuration `tilttek_exchange` : le stockage (`doctrine` ou `memory`), la connexion, le catalogue
  (`configuration` ou `doctrine`) et les récompenses, la durée de vie d'une réservation, les services des conditions et
  des dates d'adhésion, le fuseau horaire, les transferts et les échanges avec leur allocation et leur délai pour les
  nouveaux comptes, l'inventaire et la durée de vie d'une offre, et le type de la référence d'un membre ; les
  récompenses, les durées, les fuseaux horaires et les services manquants refusés à la compilation du conteneur. Les
  stockages en mémoire sont étiquetés `kernel.reset`.
- `PointsHold` : le contrat des points d'une récompense réservée — retenus, confirmés à la livraison, libérés à une
  annulation, à un refus ou à l'expiration — avec les points retenus et le solde disponible ; `SpendingPointsHold`, son
  implémentation sur `Points`, dépense tout de suite et rembourse sous la clé de dépense de la réservation, comme le
  fait `Redemptions`.
- `ExchangeServices` : `Redemptions`, l'alias `PointsHold`, `Transfers` et `Trades` avec leurs garde-fous, les stockages
  et leurs alias, l'effacement, et les commandes et les formulaires quand leurs composants sont installés.
- `DispatchingAnnouncer` : les événements des échanges distribués au répartiteur d'événements de l'application.
- Les commandes `tilttek:exchange:expire` et `tilttek:exchange:transfers`.
- `RedeemRewardType`, `TransferPointsType` et `OfferType` : les formulaires qui réservent une récompense, donnent des
  points et font une offre ou une contre-offre.
- `ExchangePrivacy` : l'exportation et l'effacement des réservations, des transferts et des offres d'un membre pour
  `phil/privacy-bundle`.
- La recette Flex dans `recipe/0.1` : le bundle et `config/packages/tilttek_exchange.yaml`, avec les transferts et les
  échanges désactivés.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
