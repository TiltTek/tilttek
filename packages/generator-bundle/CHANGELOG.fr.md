<!-- phil-dev source-sha256=d45f074592c9e0c17209c672083d412434d2dedc700513e5829a1942ce34b4fe -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/generator-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.4.0-alpha.

### Ajouté

- Le catalogue est lu, vérifié et compilé au préchauffage du cache, par `cache:clear` ou `cache:warmup` : le premier
  tirage après un déploiement n'en paie plus le prix.

### Modifié

- **Vitesse :** un tirage ne lit et ne compile que le générateur qu'il nomme et ce que celui-ci appelle, directement ou
  non. Chaque requête lisait, vérifiait et compilait tout le catalogue : avec 577 fichiers, plus d'une seconde de temps
  processeur par page. Le catalogue entier est maintenant vérifié une seule fois, à l'écriture de son cache.
- Un catalogue invalide arrête le préchauffage du cache, avec tous ses problèmes, au lieu d'échouer au premier tirage.
- Le cache du catalogue est `tilttek_generator/catalog.data`, des données et non plus du PHP. Il est réécrit quand le
  conteneur est reconstruit : un changement des limites ou des langues fait revérifier le catalogue.
- Exige `tilttek/generator` 0.4.0-alpha.

### Corrigé

- `limits.milliseconds` et `limits.draw_milliseconds` comptent le temps de processeur, et non plus le temps de
  l'horloge : une page répondait 500 quand un serveur occupé faisait attendre un tirage ordinaire. Avec FrankenPHP ou un
  autre PHP compilé pour les fils, l'horloge est lue comme avant.

## 0.3.0-alpha - 2026-12-26

### Sécurité

- Exige `tilttek/dice` 0.4.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus acceptées.
- Exige `tilttek/generator` 0.3.0-alpha, son dernier correctif de sécurité ; les versions antérieures ne sont plus
  acceptées.
- Les fichiers du catalogue sont lus dans les limites de `tilttek_generator.limits` : leur nombre, leurs octets et les
  valeurs qu'ils contiennent.

### Ajouté

- Les limites `draw_megabytes`, `files`, `file_bytes`, `load_bytes`, `values`, `templates`, `template_bytes`,
  `catalog_bytes` et `letters` de `tilttek/generator` dans `tilttek_generator.limits`.
- `Application\Exception\StateNotKept`, levée par un `StateStore` qui n'a pas pu garder ou oublier un état.

### Modifié

- Un catalogue ou un tirage qui dépasse les nouvelles limites, accepté avant, est refusé ; relevez-les dans
  `tilttek_generator.limits`.
- **Rupture :** une application qui n'écrivait que certaines clés de `limits`, ou dans un autre ordre que la
  documentation, tourne maintenant avec les limites qu'elle nomme ; voir
  [Mise à niveau](doc/fr/upgrading.md#de-02-à-03).

### Corrigé

- `CacheStateStore` lève `StateNotKept` quand le *pool* de cache n'enregistre ou n'efface pas un état, au lieu de le
  passer sous silence : le tirage suivant repartait de l'état d'avant. `tilttek:generator:draw` le dit et échoue.
- Chaque clé de `limits` atteint la limite qu'elle nomme, quel que soit l'ordre où l'application les écrit : elles
  étaient passées par position, si bien que `limits: { letters: 500 }` seul réglait la limite de profondeur à 500.

## 0.2.7-alpha - 2026-12-22

### Sécurité

- Refuse `twig/twig` avant la 3.32.1 quand il est installé : la version de sécurité de Twig du 2026-12-21 corrige les
  avis sur les versions antérieures, qui ne sont plus acceptées. Les avis corrigés : `CVE-2026-156287` (élevé),
  `CVE-2026-156288`, `CVE-2026-156285` et `CVE-2026-156286`.
- Exige `tilttek/generator` 0.2.6-alpha, son dernier correctif de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.2.6-alpha - 2026-12-18

### Sécurité

- Refuse `symfony/http-foundation` et `symfony/routing` avant la 8.2.2 quand ils sont installés : le paquet s'en sert à
  l'exécution quand l'application les a, et les versions de sécurité de Symfony du 2026-12-16 corrigent les avis sur les
  versions antérieures, qui ne sont plus acceptées. Les avis corrigés : `symfony/http-foundation` `CVE-2026-149603`
  (élevé), `CVE-2026-149628` (élevé), `CVE-2026-151726` (élevé), `CVE-2026-149601`, `CVE-2026-149602`,
  `CVE-2026-149622`, `CVE-2026-151222` et `CVE-2026-150267` ; `symfony/routing` `CVE-2026-149619`, `CVE-2026-149620` et
  `CVE-2026-149621`.

## 0.2.5-alpha - 2026-12-01

### Sécurité

- Exige `tilttek/generator` 0.2.4-alpha, qui exige `twig/twig` 3.31.1 ou plus récent, dont le bac à sable vérifie la
  politique en plus d'endroits ; les versions antérieures ne sont plus acceptées.

## 0.2.4-alpha - 2026-11-25

### Sécurité

- `twig/twig` 3.31.1 ou plus récent requis, pour les correctifs de son bac à sable dans 3.31.1 ; les gabarits des
  générateurs produisent leur rendu dans un `Twig\Sandbox\Sandbox` de `tilttek/generator`.

## 0.2.3-alpha - 2026-11-24

### Modifié

- La documentation en français : les lignes de sa page sur l'API tiennent en 120 colonnes.
- `tilttek/dice` 0.3 requis : 0.2 n'est plus accepté.

### Sécurité

- `twig/twig` 3.31 ou plus récent requis, pour les correctifs de son bac à sable dans 3.29 ; les gabarits des
  générateurs produisent leur rendu dans un `Twig\Sandbox\Sandbox` de `tilttek/generator`.

## 0.2.2-alpha - 2026-11-20

### Modifié

- `tilttek/dice` 0.2 ou 0.3 requis : 0.1 n'est plus accepté.

## 0.2.1-alpha - 2026-11-17

### Modifié

- `tilttek/dice` 0.3 accepté, tout comme 0.1 et 0.2.

## 0.2.0-alpha - 2026-11-14

### Ajouté

- Les limites `steps`, `bytes` et `megabytes` de `tilttek/generator` dans `tilttek_generator.limits`.
- Les attributions des résultats dans le gabarit `@TilttekGenerator/draw.html.twig`, dans un paragraphe de classe
  `tilttek-generator-attribution`, et dans la cible `attribution` du contrôleur Stimulus, rafraîchie à chaque tirage ;
  l'API les donne sous `attributions`.
- Un test qui vérifie que chaque gabarit des générateurs est chargé depuis un fichier compilé du dossier du cache,
  jamais par `eval()`.

### Modifié

- `tilttek_generator.cache` est le dossier des gabarits compilés de Twig, `%kernel.cache_dir%/tilttek_generator/twig`
  par défaut, `true` désignant la valeur par défaut ; `false` et un texte vide sont refusés, pour que les gabarits ne
  soient jamais chargés par `eval()`.
- `tilttek/generator: ^0.2@dev`, pour ses nouvelles limites et attributions.
- `tilttek/dice` 0.2 accepté, tout comme 0.1.

## 0.1.0-alpha - 2026-11-12

### Ajouté

- `CachedCatalog` : les listes et les générateurs des fichiers et des dossiers, ou de `config/generators` du projet,
  gardés dans un fichier PHP du cache et réécrits en mode débogage quand un fichier change, même dans la seconde où le
  cache a été écrit, `FileChanges` interrogeant les fichiers chaque fois ; `GeneratorFactory`, qui construit le
  `Generator` public avec les limites, la langue et les grammaires configurées, et les dés de `tilttek/dice-bundle`
  quand il est installé.
- La configuration `tilttek_generator` : chemins, langue par défaut, mots à h aspiré de la grammaire française, mots
  avec un a tonique de la grammaire espagnole, limites, cache de Twig, tables aléatoires de la bibliothèque (`tables`)
  et leur langue (`tables_locale`, anglais ou français), stockage des états, son pool et son verrou (`state`), et l'API
  de tirage avec ses générateurs publics, ses clients, ses jetons et ses limiteurs de débit ; les tirages publics
  limités par adresse par défaut, soixante par minute (`api.public_limit`), sur le constructeur de limiteurs de débit de
  `symfony/rate-limiter`, et le conteneur refusé par `PublicRateLimiterPass` quand ce constructeur manque.
- La fonction Twig `tilttek_draw`, le gabarit `@TilttekGenerator/draw.html.twig`, et le contrôleur Stimulus qui tire de
  nouveau sur place, en écrivant les résultats comme du texte, avec son état et `aria-busy`, mappé pour AssetMapper.
- Les commandes `tilttek:generator:validate`, qui énumère chaque problème, `tilttek:generator:create`, qui écrit un
  générateur de texte, structuré, de carte ou avec mémoire, ou copie une table aléatoire de la bibliothèque sous un
  nouveau nom (`--from`), en anglais ou en français (`--locale`), et `tilttek:generator:draw`, qui tire depuis l'état
  gardé sous `--key`, oublié d'abord par `--reset`, et écrit l'état qu'il laisse.
- Les tables avec mémoire : `MemoryTables`, public, qui tire depuis l'état gardé par générateur et par clé et garde le
  nouveau, et lit, fixe et oublie un état, en refusant une clé vide ou de plus de 200 caractères (`InvalidStateKey`) ;
  le port `StateStore`, public, sur un pool de cache PSR-6 sans expiration sous des clés hachées (`CacheStateStore`,
  clés hachées par SHA-256), en mémoire réinitialisée avec le noyau (`InMemoryStateStore`), ou le propre service de
  l'application ; le port `StateLock`, désactivé par défaut, sur la fabrique de verrous de Symfony que nomme
  `state.lock` (`SymfonyStateLock`, un verrou par une empreinte SHA-256 du générateur et de la clé, attendu et gardé 30
  secondes au plus), qui tient un tirage du chargement de son état à l'enregistrement du nouveau, ainsi qu'une fixation
  ou un oubli, pour que deux tirages sur le même état ne perdent pas une mise à jour ; `symfony/lock` suggéré.
- L'API de tirage : `ApiAccess`, `Client` et `Grant`, désactivés par défaut, les générateurs publics comptés par adresse
  et les clients par un jeton comparé en temps constant ; `DrawRequest`, qui lit l'état qu'une table avec mémoire a
  renvoyé (`state[name]=value`) et répond avec le nouveau, et refuse avec un 400 un nom, un germe ou un état qui n'est
  pas en UTF-8 ; `DrawController` et sa route, qui répond en JSON avec `no-store`, et en détails de problème pour 400,
  401, 403, 404, 422 et 429 avec `Retry-After`, la cause d'un tirage échoué dite à un client et non au public ; le port
  `DrawRateLimiter` sur les limiteurs de débit de Symfony.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
