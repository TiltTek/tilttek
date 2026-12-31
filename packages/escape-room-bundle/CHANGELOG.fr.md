<!-- phil-dev source-sha256=9bc5c8467abc5371502736e9a05b91c7fbc6b365221105be613b21b6401d60ff -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/escape-room-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.7.0-alpha.

### Ajouté

- `GameDesk::withoutPuzzles()` : une partie lue sans ses énigmes quand le catalogue a changé depuis, et
  `GameRecord::$deadline`. Voir [Mettre à niveau](doc/fr/upgrading.md#un-magasin-de-parties-à-vous) pour un
  `GameStore` à vous.

### Corrigé

- Une équipe retire son résultat du classement public même si la salle, une énigme ou un indice de sa partie a quitté le
  catalogue : `GameDesk::consent($id, false)` n'arrivait pas à lire la partie, sa page répondait 404, et le résultat
  restait public. La page d'une telle partie dit maintenant où en est le résultat, avec le bouton qui le retire.
- La documentation installe les recettes du kit une à la fois, et dit que `symfony/http-client` est nécessaire : sa
  commande en nommait plusieurs, ce que `ux:install` refuse.

## 0.6.0-alpha - 2026-12-29

**À la mise à niveau** : sur MySQL et MariaDB, exécutez la migration que le prochain `doctrine:migrations:diff` écrit,
qui amène les identifiants à `utf8mb4_bin` et garde chaque ligne. Elle s'arrête si une table contient deux identifiants
qui ne diffèrent que par des espaces finales. Voir [Mettre à niveau](doc/fr/upgrading.md#la-collation-des-identifiants).
Sur PostgreSQL, il n'y a rien à exécuter.

### Sécurité

- Sur MySQL et MariaDB, les parties, résultats et réservations de l'équipe `ann` ne sont plus lus, exportés ni effacés
  comme ceux d'`Ann` ou d'`ánn`, et les places de deux séances dont les identifiants diffèrent par la casse ne sont plus
  comptées ensemble : les tables prenaient la collation par défaut du serveur, qui ignore la casse et les accents.
  `EscapeRoomTables::configure()` prend la plateforme de la connexion, que l'écouteur de schéma donne.
- Sur MySQL et MariaDB, les parties et les réservations d'une équipe ou d'une séance ne sont plus pris pour ceux d'un
  identifiant qui ne diffère que par des espaces finales, que ces bases ignorent : les longueurs sont comparées aussi.

### Modifié

- Les dépendances de développement acceptent `phil/privacy-bundle` 0.7, la version mineure qu'ouvre sa branche
  principale, ainsi que 0.6.

## 0.5.1-alpha - 2026-12-22

### Modifié

- La console suit les nouveaux `Button` et `Alert` de `phil/ux-kit-bundle` : le bouton qui met fin à la partie et le
  refus d'un geste sont en `danger`, qui remplace `destructive` ; le refus, rendu avec la page, n'a plus de rôle live.
- Le classement a un budget de requêtes dans les tests : une seule, quel que soit le nombre d'équipes. Les exigences
  de développement prennent `phil/dev-tools` 0.9, qui les compte.

### Corrigé

- L'échéance d'une partie est juste autour d'un changement d'heure, quand l'horloge est dans un fuseau qui en a un :
  l'écart était d'une heure.

### Sécurité

- Exige `twig/twig` 3.32.1 : la version de sécurité de Twig du 2026-12-21 corrige les avis sur les versions antérieures,
  qui ne sont plus acceptées. Les avis corrigés : `CVE-2026-156287` (élevé), `CVE-2026-156288`, `CVE-2026-156285` et
  `CVE-2026-156286`.

## 0.5.0-alpha - 2026-12-18

Exige la prochaine version mineure de `tilttek/escape-room`, qui apporte les choix d'une énigme et le temps de remise en
place d'une salle.

### Ajouté

- Les options `reset` et `choices` d'une salle : les secondes qu'il faut au personnel pour la remettre en place, et les
  choix montrés pour chaque énigme à choix multiple, par identifiant d'énigme.
- `GameDesk::choose()`, qui joue le choix retenu par une équipe et garde au journal de la partie les choix montrés et
  celui retenu, et `GameDesk::readyAt()`, le moment où la salle est prête pour l'équipe suivante.

### Modifié

- Les dépendances de développement prennent `phil/ux-kit-bundle`, le nouveau nom de `phil/ux-kit`, que les suggestions
  nomment aussi.
- Accepte `tilttek/escape-room` 0.2, la version mineure qu'ouvre sa branche principale, ainsi que 0.1.1.
- Accepte `tilttek/puzzle-builder` 0.2, la version mineure qu'ouvre sa branche principale, ainsi que 0.1.1.

### Corrigé

- Les actions de la console et l'accord de l'équipe répondent avec `Vary: Accept`, puisque chacun choisit entre une
  redirection et du JSON d'après cet en-tête : un cache partagé ne sert plus l'une à une requête qui demandait l'autre.

## 0.4.0-alpha - 2026-12-16

`GameStore` et `ResultStore` changent, `tilttek_escape_room_game` gagne une
colonne, et les sujets Mercure changent de nom à chaque période ; voyez [Mettre à niveau](doc/fr/upgrading.md).

### Sécurité

- Un coup ne réécrit la partie qu'à la révision où il l'a lue : `GameStore::update()` aboutit par une seule requête
  conditionnée par la révision, et un coup qui a perdu la course est refusé par `DeskRefused::moved()` au lieu d'écrire
  sur la partie un état lu avant. La fin d'une partie, ou un consentement, lus avant un retrait ne publient plus le
  résultat de nouveau (audit T-16), deux consentements ne laissent plus le résultat public quand la partie est privée
  (audit T-22), et un consentement lu avant un effacement ne ramène plus la partie ni son résultat (audit T-54).
- Un résultat est une copie de sa partie à une révision, consentement compris : `ResultStore::record()` l'écrit, dans
  une transaction qui verrouille la ligne de la partie, seulement tant que la partie est à cette révision, pour que le
  classement lise le consentement qu'a écrit le dernier coup (audit T-16, T-22, T-54).
- `expire()`, dont la réclamation ne peut se faire deux fois, rejoue la fin sur la partie telle qu'elle est écrite quand
  un autre coup l'a écrite après la réclamation, trois fois au plus.
- Les parties gardées dans Doctrine comptent leurs propositions dans un magasin que lit chaque *worker* : sans
  `symfony/rate-limiter`, le conteneur n'est pas construit à moins que `guess_limiter` nomme un limiteur ; le compte en
  mémoire reste pour les parties en mémoire (audit T-66).
- Le classement est servi `no-store`, au lieu de public pendant une minute : un résultat dont l'équipe a retiré son
  consentement le quitte à la lecture suivante (audit T-69).
- Le sujet d'une partie finit par le numéro de sa période, longue de `mercure.subscription_lifetime` secondes, 300 par
  défaut ; un coup va au sujet de la période où il est joué, et le jeton d'un abonnement expire avec sa période. Les
  contrôleurs Stimulus renouvellent l'abonnement par `GET /escape-room/screen/{game}/subscription`, qui demande de
  nouveau à `EscapeRoomAccess` : un spectateur qui a perdu le droit de regarder cesse d'apprendre les coups en une durée
  au plus, quoi que fasse le hub d'une connexion déjà ouverte (audit T-81).
- La version de l'écran d'indices est tirée de ce qu'il montre seulement, sa minuterie à part : un spectateur ne peut
  plus y lire le moment où l'équipe propose. La console garde une version de tout l'état (audit T-84).
- Exige `symfony/http-foundation`, `symfony/http-kernel` et `symfony/routing` en 8.2.2 : les versions de sécurité de
  Symfony du 2026-12-16 corrigent les avis sur les versions antérieures, qui ne sont plus acceptées. Les avis corrigés :
  `symfony/http-foundation` `CVE-2026-149603` (élevé), `CVE-2026-149628` (élevé), `CVE-2026-151726` (élevé),
  `CVE-2026-149601`, `CVE-2026-149602`, `CVE-2026-149622`, `CVE-2026-151222` et `CVE-2026-150267` ;
  `symfony/http-kernel` `CVE-2026-149617` (élevé), `CVE-2026-149618`, `CVE-2026-149623`, `CVE-2026-149630`,
  `CVE-2026-149636`, `CVE-2026-149646`, `CVE-2026-150097` et `CVE-2026-151743` ; `symfony/routing` `CVE-2026-149619`,
  `CVE-2026-149620` et `CVE-2026-149621`.

### Ajouté

- `GameStore::create()`, `GameStore::update()`, `Contract\GameRecord`, `StoredGame::$revision` et
  `DeskRefused::moved()`.
- La route `tilttek_escape_room_screen_subscription`, l'option `mercure.subscription_lifetime`,
  `EscapeRoomTopics::expiresAt()`, `ScreenSubscriptions::renewIn()`, `Views::console()`, et les valeurs `renew-url` et
  `renew-in` des contrôleurs Stimulus.
- La colonne `revision` de `tilttek_escape_room_game`.

### Modifié

- `GameStore::find()` rend un `GameRecord` ; `GameStore::eraseTeam()` fait avancer la révision des parties qu'il change.
- `ResultStore::record()` prend la révision de la partie ; `InMemoryResultStore` prend le magasin des parties.
- `EscapeRoomTopics::topic()` prend le moment ; `MercureScreenPublisher` et `ScreenSubscriptions` prennent une horloge.
- `ConsentController` répond 409 à un choix envoyé pendant qu'un autre coup écrivait la partie.
- Les dépendances de développement prennent `phil/privacy-bundle` 0.6, la version mineure publiée le 2026-12-11, et
  aucune plus ancienne.

### Retiré

- `GameStore::save()` et `ResultStore::consent()` : un consentement réécrit le résultat avec la partie.

## 0.3.0-alpha - 2026-12-11

### Sécurité

- Exige Symfony UX 3.9 (`symfony/ux-twig-component`), pour son durcissement des requêtes auxquelles les composants
  répondent ; les versions antérieures ne sont plus acceptées.

### Ajouté

- `GameStore::claimExpiry()` retire l'échéance d'une partie dont la minuterie tourne encore, par une écriture
  conditionnelle, et dit s'il l'a fait. Une implémentation propre à l'application l'ajoute.

### Modifié

- `GameDesk::expire()` réserve l'échéance de la partie avant d'y mettre fin : quand deux exécutions mettent fin à la
  même partie en même temps — deux *workers* sans verrou partagé, la commande à côté de la planification —, seule celle
  dont la réservation aboutit distribue `GameFinished` et envoie `finish` aux écrans.

## 0.2.2-alpha - 2026-12-02

### Modifié

- La planification `tilttek_escape_room` a un état par défaut : le bundle ajoute en tête `stateful: true` et
  `process_only_last_missed_run: true` à `scheduler.schedules.tilttek_escape_room` de Symfony 8.2, pour qu'un *worker* qui
  redémarre reprenne où le précédent s'est arrêté, envoie en une seule les exécutions manquées entre-temps et tourne
  sous le verrou `scheduler_tilttek_escape_room` de `lock.factory` quand ce service existe. La configuration
  `scheduler.schedules.tilttek_escape_room` de l'application passe par-dessus ces options ; la doc dit comment
  partager le bassin et le verrou entre des hôtes.

## 0.2.1-alpha - 2026-12-01

### Modifié

- Les prérequis de développement acceptent `phil/privacy-bundle` 0.4, la version mineure de sa branche principale et
  aucune plus ancienne, pour que le paquet s'installe seul à côté de ce bundle.

### Sécurité

- Exige `tilttek/escape-room` 0.1.1-alpha, qui n'accepte plus les versions vulnérables de ses propres dépendances ; les
  versions antérieures ne sont plus acceptées.
- Exige `tilttek/puzzle-builder` 0.1.1-alpha, dont `Progress::fromArray()` refuse les coups qui n'ont pas pu être joués
  ; les versions antérieures ne sont plus acceptées.

## 0.2.0-alpha - 2026-11-25

L'effacement d'un membre supprime ce qui ne sert plus et ne pseudonymise que ce dont une partie en cours ou une
réservation a besoin ; la raison de chaque choix est dans [Vie privée](doc/fr/privacy.md#erasure). Un `GameStore` ou un
`ScreenStore` à vous implémente `forget()`, et un `ResultStore` à vous implémente `forgetTeam()` à la place
d'`eraseTeam()`.

### Ajouté

- `GameStore::forget()` et `ScreenStore::forget()`, qui suppriment les parties et les écrans nommés, sur Doctrine DBAL
  par pages de 500 identifiants et en mémoire.
- `ResultStore::forgetTeam()`, qui supprime les résultats d'une équipe.

### Modifié

- `EscapeRoomPrivacy::erase()` supprime les parties du membre qui sont finies, leurs écrans, et chaque résultat du
  membre ; une partie encore en cours continue sous le pseudonyme, avec le consentement à montrer son résultat retiré ;
  un écran que le membre a montré comme animateur est supprimé une fois sa partie finie ou disparue, et garde le
  pseudonyme tant qu'elle se déroule ; les réservations restent sous le pseudonyme. Le rapport nomme aussi
  `tilttek_escape_room_screen.game`, et chaque colonne comme `deleted`, ou `pseudonymised` tant qu'une partie se déroule
  et pour les réservations.
- `GameStore::eraseTeam()` retire le consentement à montrer le résultat de chaque partie qu'il réécrit.

- Les prérequis de développement acceptent `phil/privacy-bundle` 0.3, la version publiée le 2026-11-24, et aucune
  version antérieure, pour que le paquet s'installe seul à côté de la version publiée de ce bundle.

### Retiré

- `ResultStore::eraseTeam()` : un résultat retiré ne sert à rien, et `forgetTeam()` le supprime.

### Sécurité

- `twig/twig` 3.31.1 ou plus récent requis, pour les correctifs de sécurité de cette version : son bac à sable vérifie
  la politique à plus d'endroits, et un gabarit ne peut plus remplacer le contenu d'un `Markup`.

## 0.1.1-alpha - 2026-11-24

### Modifié

- Les prérequis de développement acceptent `phil/privacy-bundle` 0.2, sa dernière version mineure publiée, et aucune
  version antérieure, pour que le paquet s'installe seul à côté de la version publiée de ce bundle.
- Requiert la dernière version mineure de chaque dépendance : `doctrine/orm` 3.8, `doctrine/dbal` 4.6,
  `doctrine/doctrine-bundle` 3.4, `twig/twig` 3.31, `symfony/ux-twig-component` 3.8, `symfony/service-contracts` 3.8.

## 0.1.0-alpha - 2026-11-20

### Ajouté

- `TilttekEscapeRoomBundle` et la configuration `tilttek_escape_room` : le stockage, la connexion, les salles ou le
  catalogue de l'application, l'accès, les noms des équipes, les réservations et les règles des salles, la limite des
  propositions, le planificateur, Mercure, la mise en page, la taille du classement, le kit, la célébration, le domaine
  de traduction et le type d'un membre.
- `Application\GameDesk` : une partie lancée sous un identifiant que choisit l'application ; chaque coup lu dans le
  stockage, joué, réécrit avec le moment où son compte à rebours atteint zéro, et annoncé aux écrans ; le résultat d'une
  évasion enregistré ; l'écran des indices gardé ; les expirations une seule fois chacune, la plus ancienne en premier,
  par lots de 1 à 1 000 ; le consentement ; le classement public.
- `Application\Contract\RoomCatalog`, `EscapeRoomAccess`, `TeamNames`, `GameStore`, `ResultStore`, `ScreenStore`,
  `PartyBookings` et `ScreenPublisher`, avec `ConfiguredRoomCatalog`, `NoEscapeRoomAccess` et `UnnamedTeams` ;
  `Application\Screen`, `ScreenKind`, `StoredGame`, `EscapeRoomTopics` et `Exception\DeskRefused`.
- `EscapeRoomTables` et `EscapeRoomSchemaListener` : les cinq tables des parties, des résultats, des écrans, des
  réservations et des verrous des séances, ajoutées au schéma que l'ORM génère ; `DbalGameStore`, `DbalResultStore`,
  `DbalScreenStore` et `DbalSeatLedger`, une réservation décidée et écrite sous le verrou de sa séance.
- `InMemoryGameStore`, `InMemoryResultStore`, `InMemoryScreenStore` et `InMemorySeatLedger`, étiquetés `kernel.reset`.
- Les réservations des séances sur `phil/reservation`, branchées quand il est installé, dans la base de données ou en
  mémoire ; celles de l'application sinon.
- `EscapeRoomSchedule`, `ExpireDue` et `ExpireDueHandler` pour Symfony Scheduler ; la commande
  `tilttek:escape-room:expire`.
- `MercureScreenPublisher`, `ScreenSubscriptions` et `MercureHubPass` : chaque coup annoncé par une mise à jour privée
  qui ne nomme que le coup, le hub nommé ou détecté, le témoin d'autorisation du sujet de la partie.
- Les routes de la console, de l'écran des indices et de son état, du consentement et du classement ;
  `ConsoleController`, `ScreenController`, `ConsentController` et `LeaderboardController`, avec `Screens` et `Views`.
- Les gabarits de la console, de l'écran des indices, de son état et du classement, faits des recettes `Card`, `Badge`,
  `Button`, `Alert` et `Celebration` du kit PHIL UX ; les fonctions Twig `tilttek_escape_room_kit`,
  `tilttek_escape_room_domain` et `tilttek_escape_room_clock` ; les textes en anglais et en français.
- Les contrôleurs Stimulus `screen` et `console` de `@tilttek/escape-room`, avec les événements DOM
  `tilttek-escape-room:moved` et `tilttek-escape-room:finished`.
- `EscapeRoomPrivacy` pour `phil/privacy-bundle` : les parties, les résultats, les écrans et les réservations d'un
  membre exportés, et pseudonymisés sous une seule référence `erased:` de l'effacement, leurs résultats retirés du
  classement.
- Une recette Flex dans `recipe/0.1`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
