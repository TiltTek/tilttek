<!-- phil-dev source-sha256=57349f6ab3ea84a0c2ed469f933dcf64f1dadaa950f6973c219f8aba06d1c8f7 -->
# Installation

## Prérequis

- PHP 8.5 ou plus récent, avec les extensions `mbstring` et `sodium`.
- `tilttek/activity`, `tilttek/sets`, `phil/resource` et `psr/clock`, installés avec la bibliothèque.

## Installer

```sh
composer require tilttek/collections
```

La bibliothèque n'a aucune configuration propre. Construisez le catalogue, les stockages et les services dans votre
conteneur, ou installez `tilttek/collections-bundle` sur Symfony, qui le fait à partir de sa configuration.

```php
$catalog = FixedCatalog::fromArray($definition);
$collections = new Collections($catalog, $copies, $completions, $clock, $observer);
$packs = new Packs($collections, $openings, new SecureSeeds(), $clock);
$calendar = new DailyCalendar($catalog, $picks, new DateTimeZone('America/Toronto'), 'a salt of the site', [new FixedDate('10-31', 'pumpkin')], ['crew']);
$daily = new Daily($calendar, $collections, $clock);
$projection = new DailyProjection($daily, ['page.viewed']); // hand it to the Projector of tilttek/activity
$levels = new SetLevels($collections, $sets);                // $sets: the Sets of tilttek/sets
$loot = new ActivityLoot($collections, $drops, [new LootRule('quest.completed', 2_500)], 3, 'a secret of the site');
```
