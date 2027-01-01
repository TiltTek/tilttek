<!-- phil-dev source-sha256=6e17d675d5dcaeda1dd2e462f1691ab96524d342e1b8fcf8e2c3b73ad6f6755b -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/leaderboards-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.4.1-alpha.

### Sécurité

- Refuse `tilttek/activity-bundle` avant la 0.3.1-alpha quand il est installé, dont l'export d'un membre pouvait perdre
  ses dernières entrées ; les versions antérieures ne sont plus acceptées.

### Modifié

- Les dépendances de développement acceptent `tilttek/activity` 0.2, la version mineure qu'ouvre sa branche
  principale, ainsi que 0.1.

### Corrigé

- La documentation installe les recettes du kit une à la fois, et dit que `symfony/http-client` est nécessaire : sa
  commande en nommait plusieurs, ce que `ux:install` refuse.

## 0.4.0-alpha - 2026-12-29

**À la mise à niveau** : sur MySQL et MariaDB, exécutez la migration que le prochain `doctrine:migrations:diff` écrit,
qui amène les identifiants et les codes à `utf8mb4_bin` et garde chaque ligne. Elle s'arrête si une table contient deux
identifiants qui ne diffèrent que par des espaces finales. Voir [Mise à niveau depuis la
0.3](doc/fr/database.md#mise-à-niveau-depuis-la-03). Sur PostgreSQL, il n'y a rien à exécuter.

### Modifié

- Les dépendances de développement acceptent `phil/privacy-bundle` 0.7, la version mineure qu'ouvre sa branche
  principale, ainsi que 0.6.

### Sécurité

- Refuse `tilttek/activity-bundle` avant la 0.3.0-alpha quand il est installé, où MySQL et MariaDB prenaient pour un
  seul deux membres dont les identifiants diffèrent par la casse ou les accents ; les versions antérieures ne sont plus
  acceptées.
- Sur MySQL et MariaDB, les scores, les exclusions et le choix de paraître par son nom ou un pseudonyme d'`ann` ne sont
  plus lus, remplacés, exportés ou effacés comme ceux d'`Ann` ou d'`ánn` : les tables prenaient la collation par défaut
  du serveur, qui ignore la casse et les accents. `LeaderboardsTables::configure()` prend la plateforme de la connexion,
  que l'écouteur de schéma donne.
- Sur MySQL et MariaDB, les scores, exclusions, ligues, meneurs et apparences de `ann` ne sont plus lus, comptés,
  exportés ni effacés comme ceux d'un membre dont l'identifiant ne diffère que par des espaces finales, que ces bases
  ignorent : les longueurs sont comparées aussi. Une ligne dont la clé est déjà celle de l'autre est refusée avec
  `IdentifierTaken`, et la sienne reste telle quelle. Une projection le journalise comme une erreur, saute le score ou
  la place dans la ligue et continue pour les autres ; corrigez l'un des deux identifiants, puis reconstruisez-la. Toute
  autre erreur l'arrête encore.

## 0.3.2-alpha - 2026-12-22

### Modifié

- La page des gabarits ne nomme plus que le kit PHIL UX, celui dont les recettes construisent le paquet : le kit
  Shadcn n'est plus présenté comme en produisant le même rendu.
- Un classement a un budget de requêtes dans les tests : huit, quel que soit le nombre de membres classés. Les
  exigences de développement prennent `phil/dev-tools` 0.9, qui les compte.

### Sécurité

- Refuse `twig/twig` avant la 3.32.1 quand il est installé : la version de sécurité de Twig du 2026-12-21 corrige les
  avis sur les versions antérieures, qui ne sont plus acceptées. Les avis corrigés : `CVE-2026-156287` (élevé),
  `CVE-2026-156288`, `CVE-2026-156285` et `CVE-2026-156286`.

## 0.3.1-alpha - 2026-12-18

### Modifié

- Les dépendances de développement prennent `phil/ux-kit-bundle`, le nouveau nom de `phil/ux-kit`, que les suggestions
  nomment aussi.

### Sécurité

- Refuse `symfony/cache` avant la 8.2.2 quand il est installé : le paquet s'en sert à l'exécution quand l'application
  l'a, et les versions de sécurité de Symfony du 2026-12-16 corrigent les avis sur les versions antérieures, qui ne sont
  plus acceptées. Les avis corrigés : `symfony/cache` `CVE-2026-149635` (élevé) et `CVE-2026-149637` (élevé).

## 0.3.0-alpha - 2026-12-16

### Ajouté

- `league_exclusions`, faux par défaut : vrai donne l'`ExclusionStore` à `Leagues`, dont les ligues appliquent alors
  les exclusions.

### Modifié

- Exige la version de `tilttek/leaderboards` publiée à côté de celle-ci, pour les exclusions dans les ligues.
- Accepte `tilttek/leaderboards` 0.4, la version mineure publiée le 2026-12-16, comme la 0.3.

## 0.2.0-alpha - 2026-12-15

### Ajouté

- `DbalExclusionStore` et la table `tilttek_leaderboards_exclusion`, de clé membre, classement (`*` pour tous) et
  début, donné à `Leaderboards` en mémoire comme en DBAL ; les exclusions sont exportées et effacées avec le membre par
  `phil/privacy-bundle`.

### Modifié

- Exige `tilttek/leaderboards` 0.3.0-alpha, publiée en même temps que cette version, pour les exclusions ; les versions
  antérieures ne sont plus acceptées.

## 0.1.5-alpha - 2026-12-11

### Sécurité

- Exige Symfony UX 3.9 (`symfony/ux-twig-component`), pour son durcissement des requêtes auxquelles les composants
  répondent ; les versions antérieures ne sont plus acceptées.

### Ajouté

- `doc/scheduling.md` dit que deux exécutions au même moment annoncent chaque instantané et chaque règlement une seule
  fois, l'insertion qui aboutit décidant quelle exécution distribue les événements ; un test lance `TakeDueHandler` sur
  ce qu'une autre exécution a pris entre-temps.

### Modifié

- `LeaderboardsExtension` sans horloge date l'écran de ligue et la célébration par l'horloge globale de Symfony,
  `Clock::get()`, et non plus par celle du système. `symfony/clock` passe des dépendances de développement aux
  dépendances.

### Corrigé

- La commande qui lance la suite d'intégration, dans `doc/testing.md`, nomme `packages/leaderboards-bundle`, le chemin
  du paquet dans le monodépôt, et non plus `packages/tilttek-leaderboards-bundle`.

## 0.1.4-alpha - 2026-12-02

### Modifié

- La planification `tilttek_leaderboards` a un état par défaut : le bundle ajoute en tête `stateful: true` et
  `process_only_last_missed_run: true` à `scheduler.schedules.tilttek_leaderboards` de Symfony 8.2, pour qu'un *worker*
  qui redémarre reprenne où le précédent s'est arrêté, envoie en une seule les exécutions manquées entre-temps et tourne
  sous le verrou `scheduler_tilttek_leaderboards` de `lock.factory` quand ce service existe. La configuration
  `scheduler.schedules.tilttek_leaderboards` de l'application passe par-dessus ces options ; la doc dit comment partager
  le bassin et le verrou entre des hôtes.

## 0.1.3-alpha - 2026-12-01

### Modifié

- Les prérequis de développement acceptent `phil/privacy-bundle` 0.4, la version mineure de sa branche principale et
  aucune plus ancienne, pour que le paquet s'installe seul à côté de ce bundle.

### Sécurité

- Exige `tilttek/leaderboards` 0.2.2-alpha, dont `Chance::roll()` amorce les dés d'une équipe sous une clé que HKDF
  dérive du secret, et non plus sous le secret lui-même ; les versions antérieures ne sont plus acceptées.

## 0.1.2-alpha - 2026-11-25

### Modifié

- Les prérequis de développement acceptent `phil/privacy-bundle` 0.3, la version publiée le 2026-11-24, et aucune
  version antérieure, pour que le paquet s'installe seul à côté de la version publiée de ce bundle.

### Sécurité

- `twig/twig` antérieur à 3.31.1 refusé, pour les correctifs de sécurité de cette version : son bac à sable vérifie la
  politique à plus d'endroits, et un gabarit ne peut plus remplacer le contenu d'un `Markup`.

## 0.1.1-alpha - 2026-11-24

### Modifié

- Les prérequis de développement acceptent `phil/privacy-bundle` 0.2, sa dernière version mineure publiée, et aucune
  version antérieure, pour que le paquet s'installe seul à côté de la version publiée de ce bundle.
- Requiert la dernière version mineure de chaque dépendance : `doctrine/orm` 3.8, `doctrine/dbal` 4.6,
  `doctrine/doctrine-bundle` 3.4, `twig/twig` 3.31, `symfony/ux-twig-component` 3.8.

## 0.1.0-alpha - 2026-11-15

### Ajouté

- `LeaderboardsTables` et `LeaderboardsSchemaListener` : les neuf tables des contributions, des pointages, des
  instantanés, de leurs lignes, des choix d'apparition des membres, des paliers, des adhésions et des semaines réglées
  des ligues, et des premières places prises, ajoutées au schéma que l'ORM génère pour leur connexion.
- `DbalScoreStore::keep()` : un pointage signalé inséré quand le membre n'en a aucun, ou sinon écrit par un `UPDATE`
  dont la condition est la comparaison de `tilttek/leaderboards`, pour que de deux signalements au même moment, le plus
  ancien ou le plus bas ne l'emporte jamais.
- `DbalScoreStore`, `DbalSnapshotStore`, `DbalAppearanceStore`, `DbalLeagueStore`, `DbalLeadStore` et `Rows` : les cinq
  stockages sur Doctrine DBAL, une contribution, un instantané, une adhésion et une première place écrits une seule fois
  par une instruction qui n'écrit rien sur un doublon, un pointage et ses bris d'égalité remplacés en une seule
  transaction, les premiers pointages lus dans l'ordre du classement parmi tout le monde ou un cercle, les contributions
  plus anciennes qu'une fenêtre retirées, un membre placé parmi sa cohorte, une semaine réglée une seule fois en une
  seule transaction, les moments dans des colonnes du type `datetime_utc_immutable`, la colonne `placing` mise entre
  guillemets par la plateforme ; testés sur SQLite, MySQL 8.4 et PostgreSQL 17.
- `TilttekLeaderboardsBundle` : la configuration `tilttek_leaderboards` — le stockage, les pointages dans Valkey, la
  connexion, le fuseau horaire, les classements avec leurs mesures, verbes, conditions de contexte, périodes, fenêtres
  glissantes, fuseaux horaires, saisons, égalités, bris d'égalité, tailles d'instantané, ligues et la façon dont leurs
  divisions sont formées, classements par objet, titres et chance des équipes, le nom de la projection, le
  planificateur, le secret de la chance, le sous-dossier des recettes du kit, la célébration et le moment où une
  première place est annoncée — `celebrate_on`, `period_close` par défaut ou `score_change` —, le domaine de traduction
  et le type d'un membre —, les noms des classements gardés tels qu'écrits, vérifiés à la compilation du conteneur.
- `LeaderboardsServices` : les stockages sur Doctrine DBAL ou en mémoire, les pointages dans Valkey sur un client que
  Symfony Cache connecte à partir d'un DSN ou sur le propre client de l'application nommé par `valkey.client` —
  l'extension redis, Relay, Predis ou valkey-glide-php —, avec des commandes courantes seulement et aucune commande de
  persistance, les classements, `Leagues`, `Leaderboards` et la projection étiquetée `tilttek_activity.projection`, qui
  reçoivent l'horloge. Les stockages en mémoire sont étiquetés `kernel.reset`.
- `DispatchingObserver`, `SnapshotTaken`, `LeagueSettled`, `TopReached`, `Summit` et `CelebrateOn` : un instantané pris,
  une semaine d'une ligue réglée et un membre qui a atteint le sommet — premier d'un instantané une fois la période
  close, en tête de la période en cours à mesure que son pointage change, ou promu au palier le plus haut — comme
  événements du répartiteur de l'application, une seule fois par classement, période et membre, chacun portant la façon
  dont le membre a choisi d'apparaître.
- `LeadWatch`, `Lead`, `LeadStore` et `InMemoryLeadStore` : avec `celebrate_on: score_change`, le stockage des pointages
  qui surveille la tête — un pointage gardé dans la période en cours qui met son membre premier parmi au moins deux,
  quand il n'était pas premier avant —, les premières places revendiquées une seule fois par classement, période et
  membre, pour qu'une reconstruction n'annonce rien de nouveau ; un pointage signalé passe par le `keep()` du stockage
  surveillé, et ne prend la tête que s'il a été gardé.
- `LeaderboardsExtension`, `LeagueView`, `CelebrationView`, `KitComponents`, `KitSubdirectoryPass` et les gabarits
  `standing.html.twig`, `division.html.twig`, `league.html.twig`, `teams.html.twig` et `celebration.html.twig` : un
  classement, un instantané, une division, l'écran de ligue d'un membre, un classement des équipes et la célébration
  d'un membre qui a atteint le sommet — les trois derniers faits des recettes `Card`, `Badge`, `Empty` et `Celebration`
  d'un kit du UX Toolkit, nommées d'après le sous-dossier du Toolkit ; la célébration accessible, son message dans une
  région active polie, sans mouvement là où il est réduit, sans son, montrée au membre seul, configurée par
  `celebration`, après la clôture de la période ou pendant que le membre mène la période en cours —, les titres que
  détient un membre, avec leurs traductions en anglais et en français.
- `SnapshotCommand` (`tilttek:leaderboards:snapshot`), `SettleCommand` (`tilttek:leaderboards:settle`), `SlideCommand`
  (`tilttek:leaderboards:slide`) et `ShowCommand` (`tilttek:leaderboards:show`).
- `LeaderboardsSchedule`, `TakeDue` et `TakeDueHandler` : le planificateur `tilttek_leaderboards` sur Symfony Scheduler,
  qui prend les instantanés, règle les semaines et fait glisser les fenêtres dues à la fréquence configurée.
- `LeaderboardsPrivacy` : l'exportation et l'effacement des pointages, des lignes, du choix, des paliers, des adhésions
  et des premières places d'un membre pour `phil/privacy-bundle`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
