<!-- phil-dev source-sha256=fe76344b6ac4ae41b862cfcff9d3bc55cd68e82bcf495e3627ca1c1f70aba5e8 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/points-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.4.1-alpha.

### Sécurité

- Refuse `tilttek/activity-bundle` avant la 0.3.1-alpha quand il est installé, dont l'export d'un membre pouvait perdre
  ses dernières entrées ; les versions antérieures ne sont plus acceptées.

### Modifié

- Les dépendances de développement acceptent `tilttek/activity` 0.2, la version mineure qu'ouvre sa branche
  principale, ainsi que 0.1.

## 0.4.0-alpha - 2026-12-29

**À la mise à niveau** : sur MySQL et MariaDB, exécutez la migration que le prochain `doctrine:migrations:diff` écrit,
qui amène les identifiants et les codes à `utf8mb4_bin` et garde chaque ligne. Elle s'arrête si une table contient deux
identifiants qui ne diffèrent que par des espaces finales. Voir [Mise à niveau depuis la
0.3](doc/fr/database.md#mise-à-niveau-depuis-la-03). Sur PostgreSQL, il n'y a rien à exécuter.

### Sécurité

- Refuse `tilttek/activity-bundle` avant la 0.3.0-alpha quand il est installé, où MySQL et MariaDB prenaient pour un
  seul deux membres dont les identifiants diffèrent par la casse ou les accents ; les versions antérieures ne sont plus
  acceptées.
- Sur MySQL et MariaDB, les points d'`ann` ne s'ajoutent plus au solde d'`Ann` ou d'`ánn`, qui pouvait les dépenser, et
  ne sont plus exportés ou effacés avec les siens ; deux clés de mouvement qui diffèrent par la casse ou les accents
  sont distinctes : les tables prenaient la collation par défaut du serveur, qui ignore la casse et les accents.
  `PointsTables::configure()` prend la plateforme de la connexion, que l'écouteur de schéma donne.
- Sur MySQL et MariaDB, le solde, les retenues, les lots et les mouvements de `ann` ne sont plus lus, comptés, exportés
  ni effacés comme ceux d'un membre dont l'identifiant ne diffère que par des espaces finales, que ces bases ignorent :
  les longueurs sont comparées aussi. Aucun ne dépense les points de l'autre.

## 0.3.2-alpha - 2026-12-26

### Corrigé

- Effacer un membre payé depuis une retenue garde le versement dans `tilttek_points_movement`, avec `erased:member` à
  la place du membre et sans cause. Il était supprimé : les points versés revenaient dans la retenue, et `release()`
  pouvait les rendre au payeur. Les versements déjà supprimés ne sont pas réécrits :
  [Vie privée](doc/fr/privacy.md#retenues-abîmées-avant-la-032) donne la requête qui énumère les retenues à contrôler.
- Le rapport d'effacement indique la colonne `cause` de `tilttek_points_movement` comme caviardée, à côté de `debit` et
  de `credit`.

## 0.3.1-alpha - 2026-12-16

### Modifié

- Exige `tilttek/points` 0.4, la version mineure publiée le 2026-12-15, et aucune plus ancienne.

### Sécurité

- Exige `tilttek/points` 0.4.1-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus acceptées.

## 0.3.0-alpha - 2026-12-11

### Ajouté

- `DbalLedger::held()`, les points qu'un compte retient, lus dans les soldes des retenues que ses mouvements `Held` ont
  alimentées. Les points de reprise de `tilttek_points_lots` gardent ce que chaque retenue ouverte a pris aux lots ; un
  point de reprise gardé avant n'en a aucune.

### Modifié

- Exige `tilttek/points` 0.3.0-alpha, publiée en même temps que cette version, pour ses retenues ; les versions
  antérieures ne sont plus acceptées.
- L'alias de la branche `main` est `0.3.x-dev`, la version mineure qu'ouvrent ces changements, pour que les paquets qui
  exigent la 0.3 s'installent à côté de la branche principale.

## 0.2.1-alpha - 2026-11-24

### Modifié

- Requiert la dernière version mineure de chaque dépendance : `doctrine/orm` 3.8, `doctrine/dbal` 4.6,
  `doctrine/doctrine-bundle` 3.4.

## 0.2.0-alpha - 2026-11-14

### Modifié

- `PointsTables` ajoute une troisième table, `tilttek_points_lots`, qui garde le point de reprise des lots de chaque
  compte dans une monnaie, en JSON à une position ; la prochaine migration de l'application la crée.
- `DbalLedger` implémente `Ledger::appendAfter()` sous la ligne de verrou du compte débité, que prennent aussi les
  paiements, et `keptLots()` et `keepLots()` sur `tilttek_points_lots` ; l'oubli des mouvements dérivés et l'effacement
  d'un membre suppriment les points de reprise.
- Le bundle requiert `tilttek/points` `^0.2@dev`, dont `DbalLedger` implémente `Ledger::appendAfter()`, `keptLots()` et
  `keepLots()`.

### Corrigé

- Une expiration ne laisse plus un solde sous zéro quand une dépense du même compte se glisse entre sa lecture des lots
  et son écriture, et ne relit plus tout l'historique du compte à chaque dépense.
- `PointsPrivacy` implémente `Phil\PrivacyBundle\Application\Contract\PersonalDataExporter` et `PersonalDataEraser`, les
  interfaces qu'expose `phil/privacy-bundle`, et le bundle l'enregistre quand elles existent : l'exportation et
  l'effacement d'un membre l'atteignent maintenant.

## 0.1.0-alpha - 2026-11-11

### Ajouté

- `PointsTables` — `tilttek_points_movement`, une ligne par mouvement avec sa clé unique, et `tilttek_points_lock`, une
  ligne de verrou par compte payeur et par monnaie qui compte ses paiements — et `PointsSchemaListener`, qui les ajoute
  au schéma que l'ORM génère pour la connexion du grand livre.
- `DbalLedger` : un mouvement écrit une seule fois par clé, l'insertion qui n'écrit rien sur un doublon selon la
  plateforme (`ON CONFLICT DO NOTHING`, `INSERT IGNORE`, `INSERT OR IGNORE`), un paiement qui met à jour la ligne de
  verrou de son compte pour tenir son verrou avant de rien lire, en READ COMMITTED sur MySQL et MariaDB et avec des
  lectures verrouillantes dans une transaction que l'application a ouverte, pour qu'il vérifie le solde qu'a laissé le
  dernier paiement, les soldes, les nets et les relevés en SQL, les mouvements dérivés oubliés avant une reconstruction,
  l'effacement d'un membre en une seule transaction, les dates en UTC, et les lignes illisibles refusées.
- `TilttekPointsBundle` et sa configuration `tilttek_points` : le stockage (`doctrine` ou `memory`), la connexion DBAL,
  les monnaies avec leur durée de vie, la monnaie par défaut, le fuseau horaire des plafonds, les règles de gain, le nom
  de la projection, la taille des lots de traitement et le type d'un membre pour le module de vie privée ; les monnaies
  et les règles sont vérifiées à la compilation du conteneur. Le grand livre en mémoire est étiqueté `kernel.reset`.
- `PointsServices` : le grand livre, `Currencies`, `Rules`, `Points`, et `PointsProjection` étiquetée
  `tilttek_activity.projection` pour `tilttek/activity-bundle`.
- Les commandes `tilttek:points:expire` et `tilttek:points:history` (`--currency`, `--after`, `--limit`).
- `PointsPrivacy` : l'exportation et l'effacement des points d'un membre pour `phil/privacy-bundle` (module
  `tilttek_points`).
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
