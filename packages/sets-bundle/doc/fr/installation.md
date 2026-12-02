<!-- phil-dev source-sha256=944d1c47c1d06e82c864685e7d1fcc8eb7d1fab5b56f1e8842a9f0fe2d8b7b3b -->
# Installation

## Prérequis

- PHP 8.5 ou plus récent et Symfony 8.2.
- `tilttek/sets`, dont le bundle enregistre `Sets`.
- Facultatifs : `symfony/console` pour la commande `tilttek:sets:deliver`, `symfony/messenger` pour le *handler* du
  message `DeliverPendingCompletions`, `symfony/scheduler` pour le planificateur `tilttek_sets` et `symfony/lock` pour
  le verrou de ce planificateur, par `lock.factory`. Le bundle enregistre chacun seulement quand son paquet est installé.

## Installer

```sh
composer require tilttek/sets-bundle
composer require symfony/console symfony/messenger symfony/scheduler
```

## Enregistrer le bundle

```php
// config/bundles.php
return [
    // ...
    Tilttek\SetsBundle\TilttekSetsBundle::class => ['all' => true],
];
```

Sans configuration, les définitions et les complétions sont gardées en mémoire, ce qui convient aux tests. Une
application nomme ses stockages, comme le montre [Configuration](configuration.md) : le stockage de complétions
implémente aussi `Tilttek\Sets\Contract\PendingDeliveries`, dont la commande et le planificateur ont besoin.
