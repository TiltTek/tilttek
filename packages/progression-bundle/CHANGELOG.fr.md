<!-- phil-dev source-sha256=8aaac1467b04d81262969548508b0335fd5d309fde6537151730cc9f99d1e2d9 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/progression-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.4.0-alpha.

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
