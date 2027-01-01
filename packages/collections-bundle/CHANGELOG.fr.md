<!-- phil-dev source-sha256=e2d083df7072e73c62e5b6e1daaef22a6559a7c5cc41ba171c3c424cd3e8393c -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/collections-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.4.1-alpha.

### Sécurité

- Refuse `tilttek/activity-bundle` avant la 0.3.1-alpha quand il est installé, dont l'export d'un membre pouvait perdre
  ses dernières entrées ; les versions antérieures ne sont plus acceptées.

### Modifié

- Accepte `tilttek/collections` 0.5, la version mineure qu'ouvre sa branche principale, ainsi que 0.4.1.
- Les dépendances de développement acceptent `tilttek/activity` 0.2, la version mineure qu'ouvre sa branche
  principale, ainsi que 0.1.

## 0.4.0-alpha - 2026-12-29

**À la mise à niveau** : sur MySQL et MariaDB, exécutez la migration que le prochain `doctrine:migrations:diff` écrit,
qui amène les identifiants à `utf8mb4_bin` et garde chaque ligne. Elle s'arrête si une table contient deux identifiants
qui ne diffèrent que par des espaces finales. Voir [Mise à niveau depuis la
0.3](doc/fr/database.md#mise-à-niveau-depuis-la-03). Sur PostgreSQL, il n'y a rien à exécuter.

### Sécurité

- Refuse `tilttek/dice-bundle` avant la 0.5.0-alpha quand il est installé, où MySQL et MariaDB prenaient pour un seul
  deux membres dont les identifiants diffèrent par la casse ou les accents ; les versions antérieures ne sont plus
  acceptées.
- Refuse `tilttek/activity-bundle` avant la 0.3.0-alpha quand il est installé, où MySQL et MariaDB prenaient pour un
  seul deux membres dont les identifiants diffèrent par la casse ou les accents ; les versions antérieures ne sont plus
  acceptées.
- Sur MySQL et MariaDB, les exemplaires, les séries, les ouvertures et les dés d'`ann` ne sont plus lus, remplacés,
  exportés ni effacés comme ceux d'`Ann` ou d'`ánn` : les tables prenaient la collation par défaut du serveur, qui
  ignore la casse et les accents. `CollectionsTables::configure()` prend la plateforme de la connexion, que l'écouteur
  de schéma donne.
- Sur MySQL et MariaDB, les exemplaires et les dés d'un membre ne sont plus pris pour ceux d'un identifiant qui ne
  diffère que par des espaces finales, que ces bases ignorent : les longueurs sont comparées aussi. Une ligne dont la
  clé est déjà celle de l'autre est refusée avec `IdentifierTaken`, et la sienne reste telle quelle. Une projection le
  journalise comme une erreur, saute la série complétée et continue pour les autres ; corrigez l'un des deux
  identifiants, puis reconstruisez-la. Toute autre erreur l'arrête encore.
- Refuse `tilttek/exchange-bundle` avant la 0.4.0-alpha quand il est installé, où MySQL et MariaDB prenaient pour un
  seul deux membres dont les identifiants diffèrent par la casse ou les accents ; les versions antérieures ne sont plus
  acceptées.

## 0.3.1-alpha - 2026-12-26

### Modifié

- Les sels omis sont dérivés de `kernel.secret` par HKDF, une clé par tirage : les jours du calendrier qui n'ont pas été
  générés à l'avance tirent d'autres objets, le butin tire autrement et son `commitment()` change. Pour garder le
  calendrier que vous avez annoncé, lancez `tilttek:collections:daily` avant la mise à jour. `verify()` prend l'ancien
  sel en deuxième argument pour les objets tombés auparavant : donnez-le sur le serveur seulement, jamais aux membres. Un
  `APP_SECRET` vide est refusé dès qu'un sel dérivé est nécessaire. `CollectionsServices::DERIVED_SALT` et
  `DERIVED_LOOT_SALT` sont retirées.
- Exige `tilttek/collections` 0.4.1 : avec une version antérieure, un jour dont l'objet change arrête la projection.

### Corrigé

- `daily.salt` et `loot.salt` acceptent une variable d'environnement, `%env(COLLECTIONS_LOOT_SALT)%`, comme la
  documentation le conseillait : le conteneur refusait de se compiler. Une variable vide, ou de moins de 32 octets, est
  refusée au premier tirage, avec un message qui nomme l'option.

### Sécurité

- **Si vous avez révélé le sel du butin sans avoir donné de `salt` dans la configuration, changez `APP_SECRET`
  maintenant.** Ce sel était une étiquette suivie de `kernel.secret` en clair, et la documentation demandait de le
  publier à la fin d'une saison : qui l'a lu peut forger ce que Symfony signe avec ce secret, comme des adresses signées
  et des témoins « se souvenir de moi ». Ne révélez jamais un tel sel par la suite. Si vous n'avez publié que son
  engagement, changez `APP_SECRET` s'il est court ou facile à deviner : il peut être cherché hors ligne.
- Refuse `tilttek/dice-bundle` avant la 0.4 quand il est installé : la 0.4.0-alpha est sa dernière version de sécurité,
  et les versions antérieures ne sont plus acceptées.

## 0.3.0-alpha - 2026-12-22

### Modifié

- Les colonnes `foil` de `tilttek_collections_copy` et de `tilttek_collections_completion`, fausses par défaut, `foil`
  dans la clé primaire des complétions, et la table `tilttek_collections_loot` : générez la migration par
  `doctrine:migrations:diff`. `DbalCopyStore::consume()`, pour les ensembles refaits à niveaux de
  `tilttek/collections`.

- Les dépendances de développement acceptent `tilttek/exchange` 0.3, la version mineure de sa branche principale, en
  plus de la 0.2.
- Les dépendances de développement prennent `tilttek/exchange` 0.4, la version mineure publiée le 2026-12-15, et aucune
  plus ancienne.
- Les dépendances de développement prennent `tilttek/dice-bundle` 0.3, la version mineure publiée le 2026-12-18, et
  aucune plus ancienne.
- L'album a un budget de requêtes dans les tests : deux, quel que soit le nombre d'exemplaires. Les exigences de
  développement prennent `phil/dev-tools` 0.9, qui les compte.

### Ajouté

- Le butin de l'activité : `loot` dans la configuration — `enabled`, `rules` avec `verb`, `chance` en dix-millièmes,
  `sets` et `weights`, `daily_cap`, `salt`, `projection` —, `ActivityLoot` et `LootProjection` étiquetées pour
  `tilttek/activity-bundle`, `DbalLootStore` et `InMemoryLootStore` ; le module de vie privée exporte et efface les
  objets tombés.
- `levels`, `foil_rewards` et `version` d'un ensemble et `foil_chance` d'un paquet dans le catalogue configuré.

### Sécurité

- Les clés quittent `tilttek_collections_copy` pour la nouvelle table `tilttek_collections_claim`, exportées et effacées
  avec le membre à qui chacune a donné un exemplaire, jamais montrées à qui détient l'exemplaire après un échange. La
  migration que génère `doctrine:migrations:diff` demande une instruction de plus pour reporter les clés : voir la page
  sur la base de données. Exige `tilttek/collections` 0.4.
- Refuse `twig/twig` avant la 3.32.1 quand il est installé : la version de sécurité de Twig du 2026-12-21 corrige les
  avis sur les versions antérieures, qui ne sont plus acceptées. Les avis corrigés : `CVE-2026-156287` (élevé),
  `CVE-2026-156288`, `CVE-2026-156285` et `CVE-2026-156286`.

## 0.2.3-alpha - 2026-11-29

### Sécurité

- `CollectionsInventory` porte l'étiquette `tilttek_exchange.connection` avec la connexion des exemplaires, nulle avec
  `store: memory`, afin que `tilttek/exchange-bundle` refuse de compiler un conteneur où les échanges déplaceraient les
  exemplaires et les points sur deux connexions.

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

- `DbalOpeningStore::complete()` : les exemplaires d'une ouverture insérée sans eux, écrits par une mise à jour une fois
  donnés, pour `tilttek/collections`, dont `Packs::open()` réserve la clé avant de donner aucun exemplaire.
- Le bundle requiert `tilttek/collections` `^0.2@dev`, dont `DbalOpeningStore` implémente
  `Pack\OpeningStore::complete()`.
- `tilttek/dice-bundle` 0.2 accepté, tout comme 0.1.
- `CollectionDiceAppearance::appearance()` prend l'accessibilité de la personne qui regarde de `tilttek/dice-bundle`
  0.2, et donne au dé d'un ensemble la même allure quelle qu'elle soit.

### Corrigé

- `CollectionsPrivacy` implémente `Phil\PrivacyBundle\Application\Contract\PersonalDataExporter` et
  `PersonalDataEraser`, les interfaces qu'expose `phil/privacy-bundle`, et le bundle l'enregistre quand elles existent :
  l'exportation et l'effacement d'un membre l'atteignent maintenant.

## 0.1.0-alpha - 2026-11-11

### Ajouté

- `AlmanacDateRule` : un objet du jour aux dates que calcule une règle de `phil/almanac`, pour 1 à 366 jours.
- `CollectionsTables`, `CollectionsSchemaListener` et `Rows` : les six tables — exemplaires, ensembles complétés,
  ouvertures, choix, objets du jour, définitions — ajoutées au schéma que l'ORM génère pour leur connexion, l'insertion
  qui n'écrit rien sur un doublon selon la plateforme, et la lecture des textes, des entiers, des booléens, des dates,
  des listes et des références.
- `DbalCopyStore`, `DbalCompletionStore`, `DbalOpeningStore`, `DbalChoiceStore` et `DbalDailyStore` : les stockages de
  la bibliothèque sur DBAL, un exemplaire réattribué par une mise à jour qui nomme son propriétaire.
- `DbalCatalog` : le catalogue dans `tilttek_collections_definition`, chaque définition en JSON dans l'ordre où elle a
  été définie la première fois, le catalogue entier vérifié avant qu'une définition soit écrite ou retirée.
- `TilttekCollectionsBundle` : la configuration `tilttek_collections` — stockage, connexion, fuseau horaire, locale,
  catalogue dans la configuration ou dans la base de données (pas les deux), raretés, objets, ensembles et paquets par
  code avec leurs clés gardées telles qu'écrites, l'objet du jour (activé, verbes, un sel secret de 32 octets ou plus ou
  un sel dérivé de `kernel.secret`, ensembles, dates fixes et calculées, projection), domaine de traduction et type de
  membre —, et le module de vie privée quand `phil/privacy-bundle` est installé.
- `CollectionsServices` : les cinq stockages sur DBAL ou en mémoire, le catalogue vérifié à la compilation du conteneur
  ou lu dans la base de données, le fuseau horaire et chaque date vérifiés eux aussi, `Collections`, `Packs` avec des
  germes sûrs, `DiceShelf`, `DailyCalendar`, `Daily`, `MemberData`, la projection étiquetée pour
  `tilttek/activity-bundle` quand l'objet du jour est activé, et l'inventaire, l'apparence des dés, les commandes et les
  fonctions Twig quand leurs paquets sont installés. Les stockages en mémoire sont étiquetés `kernel.reset`.
- `CollectionsInventory` : les exemplaires comme inventaire de `tilttek/exchange`, un refus des collections transformé
  en son `NotOwned`.
- `CollectionDiceAppearance` : le dé qu'un membre a choisi comme apparence que montre `tilttek/dice-bundle`, nommé dans
  la locale configurée.
- `DispatchingObserver` et `CopyGranted` : un exemplaire donné et le `SetCompleted` de la bibliothèque distribués comme
  événements.
- `CollectionsExtension` et les gabarits `album.html.twig`, `daily.html.twig` et `odds.html.twig`, avec leurs
  traductions en anglais et en français.
- `DailyCommand`, `GrantCommand` et `AlbumCommand` : `tilttek:collections:daily`, `tilttek:collections:grant` et
  `tilttek:collections:album`.
- `CollectionsPrivacy` : le module `tilttek_collections` de `phil/privacy-bundle`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
