<!-- phil-dev source-sha256=3b47ab4c5a87d172d34ffd089913b8dfac5182a8cc73cf810c1654081d01cf70 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/geek-dates` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.4-alpha.

### Modifié

- Accepte `phil/almanac` 0.3, la version mineure qu'ouvre sa branche principale, ainsi que 0.2.
- Les dépendances de développement nomment `phil/bench`, qui exécute les bancs d'essai.

## 0.1.3-alpha - 2026-12-18

### Modifié

- Accepte `phil/url` 0.3, la version mineure qu'ouvre sa branche principale, ainsi que 0.2.

## 0.1.2-alpha - 2026-12-16

### Modifié

- Exige `phil/url` 0.2, la version mineure publiée le 2026-12-15, et aucune plus ancienne.

## 0.1.1-alpha - 2026-12-08

### Modifié

- Exige `phil/almanac` 0.2.0-alpha, publiée en même temps que cette version ; les versions antérieures ne sont plus
  acceptées.

### Sécurité

- Exige `phil/url` 0.1.6-alpha, dont `InvalidUrl` montre une adresse refusée par sa seule origine ; les versions
  antérieures ne sont plus acceptées.

## 0.1.0-alpha - 2026-11-26

### Ajouté

- `Entry` et `Status` : une date de la culture geek avec un identifiant stable, des noms en anglais, en français et dans
  jusqu'à 32 locales, une règle de `phil/almanac`, une source https lue par `phil/url` et gardée sous sa forme
  canonique, une communauté, le jour de sa dernière vérification, jusqu'à 16 étiquettes, de 1 à 366 jours, et si elle
  est vérifiée ou encore à vérifier ; son nom dans la locale la plus proche et sa définition d'almanach.
- `EntryReader` : des entrées lues à partir de tableaux, la forme des données fournies et des propres entrées d'une
  application, tout champ inconnu refusé.
- `Catalog`, `Filter` et `Occurrence` : les entrées dans un seul fuseau horaire, les dates d'une année, d'une période ou
  d'un jour, filtrées par étiquette, communauté ou vérification, chacune avec son entrée et sa source ; les propres
  entrées d'une application ajoutées à côté de celles qui sont fournies, un identifiant en double refusé ; les années
  1000 à 3000.
- `ShippedData`, `data/dates.php` et `data/VERSION` : 18 entrées — journées des sciences, des mathématiques, de l'espace
  et de l'informatique, journées des lecteurs de Tolkien et de Douglas Adams —, chacune vérifiée contre sa source.
- `DataCheck` : chaque problème d'un ensemble de lignes, une règle qui ne se lit pas, une source ou une date de
  vérification manquante, un identifiant en double.
- Des exceptions sous une seule interface `GeekDatesException` : `InvalidEntry` et `InvalidQuery`.
- Des bancs d'essai de la construction du catalogue fourni et des dates d'un jour et d'une année.
- Le squelette du paquet : `composer.json`, `phil-dev.php` et `composer-dependency-analyser.php`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
