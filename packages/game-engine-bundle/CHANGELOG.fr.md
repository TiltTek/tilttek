<!-- phil-dev source-sha256=9881be60fc3f4607ea72ccb073aced4b9a06c260bcbab403307968de520cfdbe -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/game-engine-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.4.1-alpha.

### Corrigé

- La documentation installe les recettes du kit une à la fois, depuis l'adresse du kit PHIL UX, et dit que
  `symfony/http-client` est nécessaire : sa commande en nommait plusieurs et un kit que le Toolkit ne connaît pas, ce que
  `ux:install` refuse.

## 0.4.0-alpha - 2026-12-29

**À la mise à niveau** : sur MySQL et MariaDB, exécutez la migration que le prochain `doctrine:migrations:diff` écrit,
qui amène les identifiants et les codes à `utf8mb4_bin` et garde chaque ligne. Voir [Mise à niveau depuis la
0.3](doc/fr/storage.md#mise-à-niveau-depuis-la-03). Sur PostgreSQL, il n'y a rien à exécuter.

### Modifié

- Les dépendances de développement nomment `phil/bench`, qui exécute les bancs d'essai.

### Sécurité

- Sur MySQL et MariaDB, l'identifiant `Table-1` n'ouvre, n'allonge et ne retire plus la table `table-1` : les tables
  prenaient la collation par défaut du serveur, qui ignore la casse et les accents. `GameEngineTables::configure()`
  prend la plateforme de la connexion, que l'écouteur de schéma donne.
- Sur MySQL et MariaDB, l'identifiant `table-1` suivi d'une espace n'ouvre plus ni ne supprime la table `table-1` : ces
  bases ignorent les espaces à la fin d'un texte, et les longueurs sont comparées aussi.

## 0.3.1-alpha - 2026-12-22

### Sécurité

- Refuse `twig/twig` avant la 3.32.1 quand il est installé : la version de sécurité de Twig du 2026-12-21 corrige les
  avis sur les versions antérieures, qui ne sont plus acceptées. Les avis corrigés : `CVE-2026-156287` (élevé),
  `CVE-2026-156288`, `CVE-2026-156285` et `CVE-2026-156286`.

## 0.3.0-alpha - 2026-12-18

### Ajouté

- `view.audience_log` : sans résolveur, laisse aussi le public lire le journal entier de chaque table terminée ;
  désactivé par défaut.
- `log_page` : le nombre maximal de coups d'une page de journal, de 1 à 256 (la valeur par défaut), donné au `Tables`
  de la bibliothèque : le point d'accès du journal, `GameTables` et la commande `verify` n'en tiennent jamais plus à la
  fois.

### Modifié

- `GET /{table}/log` répond une page du journal : l'en-tête avec son engagement, `total`, au plus 256 coups à partir du
  coup `from` de la requête, 1 par défaut, et `next`, le début de la page suivante, nul sur la dernière ; un `from` hors
  du journal reçoit 400. Un lecteur met les pages bout à bout avant de les rejouer. `GameTables::finishedLogPage()`
  donne la même page.
- `Viewer::seat()` et `Viewer::audience()` prennent un dernier argument, `log`, qui dit si le lecteur peut lire le
  journal entier d'une table terminée : vrai par défaut pour un siège, si bien que les joueurs d'une table lisent le
  journal de leur partie, faux pour le public. Un résolveur donne `log: false` à un siège qui ne le peut pas, et
  `log: true` à un public qui le peut.
- `GameTables::log()` et `GameTables::finishedLog()` donnent les `LogPages` de `tilttek/game-engine`, plus un
  `GameLog` : les coups sont lus page par page à mesure qu'on les parcourt.
- `tilttek:game-engine:verify` lit le journal une page à la fois, jamais le journal entier d'un coup, et échoue quand il
  a changé pendant la lecture : un coup joué entre-temps.
- Exige `tilttek/game-engine` 0.2.0-alpha, pour son `Tables::finishedLogPage()` et ses `LogPages`.
- Les dépendances de développement prennent `phil/ux-kit-bundle`, le nouveau nom de `phil/ux-kit`, que les suggestions
  nomment aussi.
- Accepte `tilttek/game-engine` 0.2, la version mineure qu'ouvre sa branche principale, ainsi que 0.1.3.

### Sécurité

- Le public autorisé à lire la vue d'une table ne lit plus son journal entier une fois la partie terminée : le journal
  contient chaque coup tel qu'il a été joué — le texte des notes d'une scène de jeu de rôle, dont la vue ne montre que
  le nombre. Le point d'accès du journal répond 403 à un lecteur dont le `Viewer` n'a pas la permission `log`, le public
  par défaut (audit T-42).
- Le point d'accès du journal ne tient plus en mémoire le journal entier d'une table terminée, ni son JSON : une longue
  partie pouvait épuiser la mémoire du serveur à chaque lecture. Il lit au plus 256 coups par requête (audit T-46),
  `log_page` une fois réglé.
- Refuse `symfony/http-foundation` et `symfony/routing` avant la 8.2.2 quand ils sont installés : le paquet s'en sert à
  l'exécution quand l'application les a, et les versions de sécurité de Symfony du 2026-12-16 corrigent les avis sur les
  versions antérieures, qui ne sont plus acceptées. Les avis corrigés : `symfony/http-foundation` `CVE-2026-149603`
  (élevé), `CVE-2026-149628` (élevé), `CVE-2026-151726` (élevé), `CVE-2026-149601`, `CVE-2026-149602`,
  `CVE-2026-149622`, `CVE-2026-151222` et `CVE-2026-150267` ; `symfony/routing` `CVE-2026-149619`, `CVE-2026-149620` et
  `CVE-2026-149621`.

## 0.2.5-alpha - 2026-12-16

### Sécurité

- Exige `tilttek/game-engine` 0.1.2-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.2.4-alpha - 2026-12-11

### Sécurité

- Exige Symfony UX 3.9 (`symfony/ux-twig-component`), pour son durcissement des requêtes auxquelles les composants
  répondent ; les versions antérieures ne sont plus acceptées.

## 0.2.3-alpha - 2026-11-29

### Modifié

- Le bundle requiert `tilttek/game-engine` `^0.1.1@dev`, dont le bundle donne le `Contract\SeedDisclosure` à
  `Tables`.

### Sécurité

- Le service `Tilttek\GameEngine\Contract\SeedDisclosure`, quand l'application en enregistre un, est donné aux `Tables`
  de la librairie, et `GET /{table}/log` répond 409 tant qu'il retient la graine d'une table terminée : le journal d'une
  partie du jour de `tilttek/mini-games` ne montre plus, avant la fin du jour, la graine que partagent tous les joueurs
  du jour.

## 0.2.2-alpha - 2026-11-25

### Sécurité

- `twig/twig` antérieur à 3.31.1 refusé, pour les correctifs de sécurité de cette version : son bac à sable vérifie la
  politique à plus d'endroits, et un gabarit ne peut plus remplacer le contenu d'un `Markup`.

## 0.2.1-alpha - 2026-11-24

### Modifié

- `phil/ux-kit` est un prérequis de développement : le test fonctionnel produit le rendu du gabarit d'une table avec ses
  recettes Card et Badge lues depuis `vendor/`, et vérifie leur balisage à chaque exécution, sans chercher le kit à côté
  du dépôt.
- Requiert la dernière version mineure de chaque dépendance : `doctrine/orm` 3.8, `doctrine/dbal` 4.6,
  `doctrine/doctrine-bundle` 3.4, `twig/twig` 3.31, `symfony/ux-twig-component` 3.8.

## 0.2.0-alpha - 2026-11-14

### Corrigé

- `GameTables::log()` donnait le journal d'une table, germe compris, pendant que sa partie continuait, alors que le
  germe révèle les tirages à venir. Il est maintenant refusé avec `GameInProgress` jusqu'à la fin de la partie, comme
  `finishedLog()`.

### Modifié

- `tilttek:game-engine:verify` lit le journal par les `Tables` de la bibliothèque, une partie encore en cours comprise :
  son constructeur prend `Tables` au lieu de `GameTables`. Elle montre l'engagement envers le germe, jamais le germe.

## 0.1.0-alpha - 2026-11-13

### Ajouté

- `TilttekGameEngineBundle` et sa configuration `tilttek_game_engine` : le stockage, sa connexion, le cache des états,
  le verrou, Mercure, la personne qui regarde, la scène de jeu de rôle, le domaine de traduction et le sous-dossier du
  kit.
- Les jeux : chaque service qui implémente `Contract\Game` de `tilttek/game-engine`, étiqueté par autoconfiguration et
  rassemblé par nom, et la scène de jeu de rôle de la bibliothèque sur demande.
- `DbalLogStore` et `GameEngineTables` : les journaux sur Doctrine DBAL, sur MySQL, PostgreSQL ou SQLite, dans deux
  tables, les places, les options et les charges utiles en texte JSON dans l'ordre où ils ont été écrits ; l'en-tête
  d'un journal lu à partir d'une seule ligne, avec son nombre de coups et une révision qui ne descend jamais ; les coups
  lus fenêtre par fenêtre ; un coup ajouté ou repris en une seule instruction qui compare le nombre de coups et la
  révision, un coup concurrent refusé, la clé primaire contre deux coups d'un même numéro, un journal entier relu
  jusqu'au nombre de coups de sa table, et une table supprimée avec ses coups.
- `GameEngineSchemaListener` : les tables des journaux dans le schéma que l'ORM génère pour leur connexion.
- `CacheStateCache` : les états dans un pool PSR-6 sous forme du texte JSON de `Snapshot::toArray()`, avec la révision
  de leur journal et l'engagement envers leur germe, un état que JSON ne rendrait pas tel quel laissé hors du cache, ce
  que rend le pool vérifié et oublié quand il est refusé, une révision ultérieure d'une table jamais écrasée — sous le
  verrou de sa clé quand une fabrique de verrous est configurée —, et une durée de vie facultative.
- `GameTables`, `Contract\TableLock` et `SymfonyTableLock` : les tables de la bibliothèque sur les services configurés,
  étiquetées `kernel.reset`, chaque coup et chaque coup repris faits sous le verrou de leur table sur la fabrique de
  verrous de Symfony, avec sa durée de vie, et aucun coup repris une fois la partie finie.
- `SeatIdentifiers` et `IdentifyingSeat` : une table ouverte seulement avec des identifiants de place opaques, une place
  qui ressemble à une adresse courriel ou à une référence de membre refusée.
- `MercureTablePublisher` et `TableTopic` : chaque changement publié en privé sur le sujet de sa table, avec des
  identifiants et des compteurs seulement, un hub qui échoue journalisé plutôt que levé.
- `TableController`, `Viewer`, `Contract\ViewerResolver` et `AudienceViewerResolver` : les points de terminaison de la
  vue d'une place, avec ses préférences, et du journal d'une table dont la partie est finie, dont on vérifie qu'il est
  le journal de son état fini, par le résolveur de l'application, le public ouvert seulement sur demande, jamais mis en
  cache.
- `tilttek:game-engine:setup`, qui crée les tables des journaux ou montre leur SQL, et `tilttek:game-engine:verify`, qui
  rejoue un journal contre l'engagement envers son germe.
- Le gabarit d'une table fait des recettes Card et Badge du kit PHIL UX, les fonctions Twig `tilttek_game_table()`,
  `tilttek_game_engine_kit()` et `tilttek_game_engine_domain()`, et ses textes en anglais et en français.
- Le contrôleur Stimulus `game-table`, qui relit la vue de la place du lecteur à chaque mise à jour que pousse le hub
  Mercure et la distribue comme événement.
- La recette Flex, dans `recipe/0.1/`.
- Des bancs d'essai du stockage d'une table et d'une table de 8 000 coups.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
