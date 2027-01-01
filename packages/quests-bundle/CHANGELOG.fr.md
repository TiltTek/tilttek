<!-- phil-dev source-sha256=8a24e114eb0fc6f45af410dd599f5e195c1e5959a7ab5fce3d7b127202ca1b1f -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/quests-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.6.0-alpha.

**À la mise à niveau** : exécutez la migration que le prochain `doctrine:migrations:diff` écrit, qui ajoute une colonne
à `tilttek_quests_contribution` et garde chaque ligne. Voir [Mise à niveau depuis la
0.5](doc/fr/database.md#mise-à-niveau-depuis-la-05).

### Sécurité

- Refuse `tilttek/activity-bundle` avant la 0.3.1-alpha quand il est installé, dont l'export d'un membre pouvait perdre
  ses dernières entrées ; les versions antérieures ne sont plus acceptées.

### Ajouté

- Les étapes `distinct` de `tilttek/quests` 0.6, dont la colonne `mark` garde les marques.

### Modifié

- Exige `tilttek/quests` 0.6, la version mineure qu'ouvre sa branche principale, et aucune plus ancienne.
- Les dépendances de développement acceptent `tilttek/activity` 0.2, la version mineure qu'ouvre sa branche
  principale, ainsi que 0.1.

## 0.5.0-alpha - 2026-12-29

**À la mise à niveau** : sur MySQL et MariaDB, exécutez la migration que le prochain `doctrine:migrations:diff` écrit,
qui amène les identifiants et les codes à `utf8mb4_bin` et garde chaque ligne. Elle s'arrête si une table contient deux
identifiants qui ne diffèrent que par des espaces finales. Voir [Mise à niveau depuis la
0.4](doc/fr/database.md#mise-à-niveau-depuis-la-04). Sur PostgreSQL, il n'y a rien à exécuter.

### Sécurité

- Refuse `tilttek/activity-bundle` avant la 0.3.0-alpha quand il est installé, où MySQL et MariaDB prenaient pour un
  seul deux membres dont les identifiants diffèrent par la casse ou les accents ; les versions antérieures ne sont plus
  acceptées.
- Sur MySQL et MariaDB, les quêtes, invitations et duels d'`ann` ne sont plus lus, remplacés, exportés ou effacés comme
  ceux d'`Ann` ou d'`ánn`, et les progrès de l'un ne s'ajoutent plus à ceux de l'autre : les tables prenaient la
  collation par défaut du serveur, qui ignore la casse et les accents. `QuestsTables::configure()` prend la plateforme
  de la connexion, que l'écouteur de schéma donne.
- Sur MySQL et MariaDB, les accomplissements, contributions, inscriptions, invitations et duels de `ann` ne sont plus
  lus, comptés, exportés ni effacés comme ceux d'un membre dont l'identifiant ne diffère que par des espaces finales,
  que ces bases ignorent : les longueurs sont comparées aussi. Une ligne dont la clé est déjà celle de l'autre est
  refusée avec `IdentifierTaken`, et la sienne reste telle quelle. Une projection le journalise comme une erreur, saute
  l'accomplissement et continue pour les autres ; corrigez l'un des deux identifiants, puis reconstruisez-la. Toute
  autre erreur l'arrête encore.

## 0.4.3-alpha - 2026-12-22

### Modifié

- Le tableau des quêtes d'un membre a un budget de requêtes dans les tests. Les exigences de développement prennent
  `phil/dev-tools` 0.9, qui les compte.

### Corrigé

- Une quête qui revient à des dates calculées, dans un autre fuseau que celui de l'horloge, commence à son minuit autour
  d'un changement d'heure, quand l'horloge est dans un fuseau qui en a un : l'écart était d'une heure.

### Sécurité

- Refuse `twig/twig` avant la 3.32.1 quand il est installé : la version de sécurité de Twig du 2026-12-21 corrige les
  avis sur les versions antérieures, qui ne sont plus acceptées. Les avis corrigés : `CVE-2026-156287` (élevé),
  `CVE-2026-156288`, `CVE-2026-156285` et `CVE-2026-156286`.

## 0.4.2-alpha - 2026-12-18

### Sécurité

- Avec la prochaine version de `tilttek/quests`, les tirages des quêtes du jour sont calculés sous une clé que
  HKDF-SHA256 dérive de `draw.salt` (`%kernel.secret%` par défaut), et non plus sous le secret lui-même : les quêtes du
  jour de chaque membre changent une fois, le jour de la mise à jour, et une reconstruction rejoue les tirages passés
  sous la nouvelle clé.
- Exige `tilttek/quests` 0.5.1-alpha, son dernier correctif de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.4.1-alpha - 2026-12-16

### Sécurité

- Exige `tilttek/quests` 0.5.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus acceptées.

## 0.4.0-alpha - 2026-12-15

### Ajouté

- `time_limit` et `together` dans la configuration et la définition d'une quête, et `split` dans celles d'une
  récompense, lus par `tilttek/quests` ; `tilttek:quests:list` marque une récompense partagée.
- `DbalInvitationStore` et la table `tilttek_quests_invitation`, de clé quête et membre, pour les invitations aux
  quêtes d'équipe qui démarrent ensemble ; exportées et effacées avec le membre par `phil/privacy-bundle`.
- Les états `gathering` et `expired`, en anglais et en français.

### Modifié

- Exige `tilttek/quests` 0.4.0-alpha, publiée en même temps que cette version, pour `time_limit`, `together` et `split`
  ; les versions antérieures ne sont plus acceptées.

## 0.3.3-alpha - 2026-12-11

### Ajouté

- `draw` dans la configuration : combien de quêtes du jour chaque membre tire de chaque groupe, l'heure où bascule le
  jour du club, son fuseau et le sel, `%kernel.secret%` par défaut ; groupes, heure de bascule et fuseau vérifiés à la
  compilation du conteneur. Les quêtes lisent `daily` et `pool` de `tilttek/quests`, dans la configuration comme en
  base de données.
- `tilttek_quests_drawn(member, pool)`, les quêtes du jour d'un membre ; le détail montre jusqu'à quand l'occurrence
  d'une quête est ouverte, dans son fuseau (`until`, en anglais et en français).

### Modifié

- La configuration vérifie qu'une durée dure à partir d'un instant fixe plutôt que de l'horloge du système, que
  phil/dev-tools 0.5 interdit hors d'une horloge PSR-20.

## 0.3.2-alpha - 2026-11-25

### Sécurité

- `twig/twig` antérieur à 3.31.1 refusé, pour les correctifs de sécurité de cette version : son bac à sable vérifie la
  politique à plus d'endroits, et un gabarit ne peut plus remplacer le contenu d'un `Markup`.

## 0.3.1-alpha - 2026-11-24

### Modifié

- Requiert la dernière version mineure de chaque dépendance : `doctrine/orm` 3.8, `doctrine/dbal` 4.6,
  `doctrine/doctrine-bundle` 3.4, `twig/twig` 3.31.

## 0.3.0-alpha - 2026-11-17

### Modifié

- `Tilttek\Quests\Contract\TeamMembership` est un service du bundle, donné à `Quests` pour `tilttek/quests` 0.3 : le
  `NoTeamMembership` de la bibliothèque, qui refuse toute quête d'équipe, jusqu'à ce que l'application crée un alias de
  l'interface vers son propre service. Une application qui utilise des quêtes d'équipe crée cet alias avant la mise à
  niveau.
- Il requiert `tilttek/quests` 0.3.

## 0.2.0-alpha - 2026-11-14

### Modifié

- `DbalDuelStore::transition()` : un `UPDATE … WHERE status = ?` qui ne change un duel qu'à partir du statut dans lequel
  il a été lu, pour `tilttek/quests`, dont les réponses, les expirations et les victoires ne s'écrasent plus les unes
  les autres.
- Le bundle requiert `tilttek/quests` `^0.2@dev`, dont `DbalDuelStore` implémente `Store\DuelStore::transition()`.

### Corrigé

- `QuestsPrivacy` implémente `Phil\PrivacyBundle\Application\Contract\PersonalDataExporter` et `PersonalDataEraser`, les
  interfaces qu'expose `phil/privacy-bundle`, et le bundle l'enregistre quand elles existent : l'exportation et
  l'effacement d'un membre l'atteignent maintenant.

## 0.1.0-alpha - 2026-11-11

### Ajouté

- `AlmanacSchedule` et `AlmanacScheduleReader` : des quêtes qui reviennent aux dates que calcule `phil/almanac` — à
  partir d'une règle, jusqu'à une autre règle ou pendant un certain nombre de jours —, chaque occurrence nommée par la
  date de son ouverture.
- `DbalContributionStore`, `DbalEnrolmentStore`, `DbalCompletionStore` et `DbalDuelStore` : les quatre stockages de la
  bibliothèque sur Doctrine DBAL, les dates en UTC.
- `DbalCatalog` : des quêtes gardées dans la base de données comme définitions JSON, lues par le lecteur du bundle, les
  chaînes vérifiées à l'enregistrement et au retrait.
- `QuestsTables`, `QuestsSchemaListener` et `Rows` : les cinq tables — contributions, inscriptions, accomplissements,
  duels, définitions — ajoutées au schéma que l'ORM génère pour leur connexion, et l'insertion écrite une seule fois
  selon la plateforme.
- `TilttekQuestsBundle` et sa configuration `tilttek_quests` : le stockage — Doctrine DBAL ou mémoire —, la connexion,
  le fuseau horaire des dates des quêtes, le catalogue — configuré ou gardé dans la base de données, pas les deux —, les
  quêtes vérifiées à la compilation du conteneur, la durée de vie d'une offre de duel, le nom de la projection, le
  domaine de traduction et le type d'un membre pour le module de vie privée. Les stockages en mémoire sont étiquetés
  `kernel.reset`. La projection oublie sa reprise quand le noyau se réinitialise.
- `QuestsServices` : les stockages, le lecteur, le catalogue, `Quests`, `Duels`, et la projection étiquetée pour
  `tilttek/activity-bundle`, avec l'écouteur du schéma, les commandes et les fonctions Twig quand leurs composants sont
  installés.
- `DispatchingObserver`, `DuelWon` et `DuelExpired` : le `QuestCompleted` de la bibliothèque distribué tel quel, avec
  les récompenses et leurs membres, et les duels gagnés et expirés.
- `QuestsExtension` et les gabarits `list.html.twig` et `detail.html.twig`, avec leurs textes en anglais et en français.
- `ListCommand`, `ShowCommand` et `ExpireCommand` : `tilttek:quests:list`, `tilttek:quests:show` et
  `tilttek:quests:expire`.
- `QuestsPrivacy` : l'exportation et l'effacement d'un membre pour `phil/privacy-bundle`, module `tilttek_quests`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
