<!-- phil-dev source-sha256=cff034fafe76d264c5318f07091150c559f7d0325953e871bf73d26e80794436 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/progression-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.7.1-alpha.

### Sécurité

- Refuse `tilttek/activity-bundle` avant la 0.3.1-alpha quand il est installé, dont l'export d'un membre pouvait perdre
  ses dernières entrées ; les versions antérieures ne sont plus acceptées.

### Modifié

- Les dépendances de développement acceptent `tilttek/activity` 0.2, la version mineure qu'ouvre sa branche
  principale, ainsi que 0.1.

## 0.7.0-alpha - 2026-12-29

**À la mise à niveau** : sur MySQL et MariaDB, exécutez la migration que le prochain `doctrine:migrations:diff` écrit,
qui amène les identifiants et les codes à `utf8mb4_bin` et garde chaque ligne. Elle s'arrête si une table contient deux
identifiants qui ne diffèrent que par des espaces finales. Voir [De la 0.6 à la
0.7](doc/fr/upgrading.md#de-la-06-à-la-07). Sur PostgreSQL, il n'y a rien à exécuter.

### Sécurité

- Refuse `tilttek/activity-bundle` avant la 0.3.0-alpha quand il est installé, où MySQL et MariaDB prenaient pour un
  seul deux membres dont les identifiants diffèrent par la casse ou les accents ; les versions antérieures ne sont plus
  acceptées.
- Sur MySQL et MariaDB, l'expérience, les jalons et les séries d'`ann` ne sont plus lus, remplacés, exportés ou effacés
  comme ceux d'`Ann` ou d'`ánn` : les tables prenaient la collation par défaut du serveur, qui ignore la casse et les
  accents. `ProgressionTables::configure()` prend la plateforme de la connexion, que l'écouteur de schéma donne.
- Sur MySQL et MariaDB, l'expérience, les jalons, les séries et les rappels de `ann` ne sont plus lus, comptés, exportés
  ni effacés comme ceux d'un membre dont l'identifiant ne diffère que par des espaces finales, que ces bases ignorent :
  les longueurs sont comparées aussi. Une ligne dont la clé est déjà celle de l'autre est refusée avec
  `IdentifierTaken`, et la sienne reste telle quelle. Une projection le journalise comme une erreur, saute le jalon ou
  la série et continue pour les autres ; corrigez l'un des deux identifiants, puis reconstruisez-la. Toute autre erreur
  l'arrête encore.

## 0.6.0-alpha - 2026-12-26

### Modifié

- Exige `tilttek/progression` 0.6.0-alpha, publiée en même temps que cette version, pour la méthode que gagne son
  `StreakStore` ; les versions antérieures ne sont plus acceptées. Un magasin de l'application l'ajoute : voir
  [Mise à niveau](doc/fr/upgrading.md).

### Corrigé

- `DbalStreakStore::markReminded()` note l'unité pour laquelle un rappel a été donné par un `UPDATE` conditionné par le
  membre, la série et les minutes lues. `tilttek:progression:remind` ne réécrit plus un rappel coupé, mis à une autre
  heure ou effacé pendant qu'elle s'exécute, même après l'effacement du membre.
- Le message `streak.grace` a une forme pour aucun oubli restant, en anglais et en français : le traduire avec un
  compte de 0 échouait. Le gabarit du bundle ne le dessine pas dans ce cas ; un gabarit de l'application le peut.

## 0.5.1-alpha - 2026-12-22

### Sécurité

- Refuse `twig/twig` avant la 3.32.1 quand il est installé : la version de sécurité de Twig du 2026-12-21 corrige les
  avis sur les versions antérieures, qui ne sont plus acceptées. Les avis corrigés : `CVE-2026-156287` (élevé),
  `CVE-2026-156288`, `CVE-2026-156285` et `CVE-2026-156286`.

## 0.5.0-alpha - 2026-12-18

### Ajouté

- `shared_streaks.lock_factory` (`lock.factory`) : la fabrique de verrous Symfony sous laquelle `Progression::invite()`
  vérifie et écrit une invitation, pour que la limite des séries partagées tienne quand deux invitations d'un membre
  arrivent en même temps (120-48, sécurité). `symfony/lock` est désormais requis ; le magasin `memory` garde le verrou
  du processus. Une course entre processus sur SQLite le teste, avec et sans le verrou.
- `SharedStreakBroken` est réparti une fois brisée une série partagée, par le geste de l'un ou l'autre membre ou par
  `tilttek:progression:sweep` (120-47).
- `tilttek:progression:excuse --member=member:42` n'excuse que les membres nommés (120-46) ; la liste des excuses dit
  combien de membres nomme chacune.
- `DbalStreakStore` garde les membres que nomme une excuse (colonne `members` de `tilttek_progression_streak_excuse`) et
  la série où une série partagée a été vue la dernière fois (colonnes `current_run` et `last_active` de
  `tilttek_progression_shared_streak`, avec un index sur la série et la série en cours) : la prochaine migration de
  l'application ajoute les trois colonnes.

### Modifié

- L'exportation des séries partagées d'un membre masque l'autre membre (120-50) : `with` vaut `[masked]`
  (`ProgressionPrivacy::MASKED`) et `role` dit si le membre a invité ou a été invité. L'exportation énumère les excuses
  qui nomment le membre, et l'effacement le retire de chacune, en supprimant l'excuse qui ne nommait que lui ; le rapport
  nomme aussi `tilttek_progression_streak_excuse`.
- `StreakStarted` est aussi réparti quand une série d'un membre commence après une série brisée (120-44).
- Accepte `tilttek/progression` 0.5, la version mineure qu'ouvre sa branche principale, ainsi que 0.4.

## 0.4.0-alpha - 2026-12-16

### Ajouté

- Les séries de la prochaine version de `tilttek/progression` dans la configuration : `schedule` (les jours de la
  semaine que demande une série quotidienne), `catch_up` (le délai après la fin d'une unité pendant lequel un geste en
  retard compte encore pour elle) et `pause_per_year` sous chaque série, et `shared_streaks.limit` (5).
- `DbalStreakStore` garde les unités en pause, les excuses, les séries partagées et les rappels dans quatre nouvelles
  tables (`tilttek_progression_streak_pause`, `tilttek_progression_streak_excuse`,
  `tilttek_progression_shared_streak`, `tilttek_progression_streak_reminder`), que la prochaine migration de
  l'application crée.
- `tilttek:progression:remind`, à lancer une fois par heure, transmet `StreakInDanger` pour chaque membre dont l'heure
  du rappel est venue ; `tilttek:progression:excuse` excuse une panne, retire une excuse ou les énumère.
- `StreakStarted` et `StreakInDanger` sont transmis tels quels, comme `StreakBroken`.
- Le module de vie privée exporte les pauses, les rappels et les séries partagées du membre, et les efface avec lui,
  les séries partagées prenant fin aussi pour l'autre membre.

### Sécurité

- Exige `tilttek/progression` 0.4.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.3.0-alpha - 2026-12-15

### Modifié

- `DbalExperienceStore::forget()` garde les gains d'une remise à zéro de `tilttek/progression`.
- Exige `tilttek/progression` 0.3.0-alpha, publiée en même temps que cette version, dont elle suit les changements ; les
  versions antérieures ne sont plus acceptées.

## 0.2.3-alpha - 2026-12-11

### Ajouté

- `day_start` et `day_start_context` dans la configuration : l'heure où commencent les journées des membres, `HH:MM`,
  vérifiée à la compilation du conteneur, et la clé du contexte de l'activité qui contient celle d'un membre ; avec
  `04:00`, une partie finie à 1 h compte pour la veille.
- `DbalStreakStore` garde l'heure de début de chaque état dans une colonne `day_start` de
  `tilttek_progression_streak_state`, 0 par défaut pour les lignes déjà là. Une table existante reçoit la colonne par
  la prochaine migration de l'application.

## 0.2.2-alpha - 2026-11-25

### Sécurité

- `twig/twig` antérieur à 3.31.1 refusé, pour les correctifs de sécurité de cette version : son bac à sable vérifie la
  politique à plus d'endroits, et un gabarit ne peut plus remplacer le contenu d'un `Markup`.

## 0.2.1-alpha - 2026-11-24

### Modifié

- Requiert la dernière version mineure de chaque dépendance : `doctrine/orm` 3.8, `doctrine/dbal` 4.6,
  `doctrine/doctrine-bundle` 3.4, `twig/twig` 3.31.

## 0.2.0-alpha - 2026-11-14

### Modifié

- `DbalExperienceStore` et `DbalMilestoneStore` implémentent les avis de `tilttek/progression` 0.2 : une colonne
  `delivered` sur `tilttek_progression_gain` et `tilttek_progression_milestone`, vraie par défaut pour les lignes déjà
  présentes, fausse à l'insertion et mise à vrai une fois l'observateur averti ; `ofMember()` lit les lignes d'un membre
  pour l'exportation. Une table existante reçoit la colonne par la prochaine migration de l'application.
- `LevelUp`, `ReachedMilestone` et `StreakBroken` sont distribués au moins une fois : un écouteur qui a échoué est
  rappelé quand l'entrée est remise de nouveau à la projection, avec la prochaine activité du sujet, ou par
  `ProgressionProjection::deliver()`. Les écouteurs doivent être idempotents.
- Le bundle requiert `tilttek/progression` `^0.2@dev`.

### Corrigé

- L'exportation d'un membre énumère les gains et les jalons que ses gestes ont apportés à un personnage, que
  l'effacement supprimait déjà.
- `ProgressionPrivacy` implémente `Phil\PrivacyBundle\Application\Contract\PersonalDataExporter` et
  `PersonalDataEraser`, les interfaces qu'expose `phil/privacy-bundle`, et le bundle l'enregistre quand elles existent :
  l'exportation et l'effacement d'un membre l'atteignent maintenant.

## 0.1.0-alpha - 2026-11-11

### Ajouté

- `DbalExperienceStore`, `DbalMilestoneStore`, `DbalStreakStore` et `Rows` : les trois stockages sur Doctrine DBAL,
  chaque ligne écrite une seule fois par une instruction qui n'écrit rien sur un doublon, les totaux par sommes, les
  dates en UTC.
- `ProgressionTables` et `ProgressionSchemaListener` : les cinq tables des gains, des jalons, des gestes de série, des
  unités gelées et des états de série, ajoutées au schéma que l'ORM génère pour leur connexion.
- `TilttekProgressionBundle` : la configuration `tilttek_progression` — le stockage, la connexion, le fuseau horaire,
  les pistes avec leurs courbes, sujets, saisons, règles et jalons, les séries avec leur unité, leur grâce et leur
  contexte, la clé de contexte du fuseau horaire d'un membre, le nom de la projection, le domaine de traduction et le
  type d'un membre —, les noms gardés tels qu'écrits, vérifiés à la compilation du conteneur.
- `ProgressionServices` : les stockages sur Doctrine DBAL ou en mémoire, les pistes, les séries, le résolveur de fuseau
  horaire, `StreakKeeper`, `Progression` et la projection étiquetée `tilttek_activity.projection`. Les stockages en
  mémoire sont étiquetés `kernel.reset`. La projection oublie sa reprise quand le noyau se réinitialise.
- `DispatchingObserver`, `LevelUp` et `LevelDown` : les changements de niveau, les jalons atteints et les séries brisées
  comme événements du répartiteur de l'application.
- `ProgressionExtension` et les gabarits `bar.html.twig` et `streak.html.twig`, avec leurs traductions en anglais et en
  français.
- `SweepCommand` (`tilttek:progression:sweep`) et `ShowCommand` (`tilttek:progression:show`).
- `ProgressionPrivacy` : l'exportation et l'effacement de la progression d'un membre pour `phil/privacy-bundle`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
