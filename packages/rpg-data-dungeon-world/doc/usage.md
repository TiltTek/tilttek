# Usage

## Loading the system

```shell
composer require tilttek/rpg-data-dungeon-world
```

```php
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$packages = new InstalledDataPackages();

$system = $packages->load('tilttek/rpg-data-dungeon-world');
$systems = $packages->systems();          // every data package installed, by the key of its system
```

A document changed after the manifest was written is refused with an `InvalidDocument`. The package is read again at each
call: an application that loads it at each start keeps the `Systems` it read in its cache.

## Reading the records

```php
$system->term('monster.ankheg')->names->in('en');          // "Ankheg"
$system->dice('damage-fighter')->notation;                 // "1d10"
$system->difficulty('move')->band('partial')?->number;     // 7
$system->difficulty('modifier')->band('plus-2')?->number;  // 16
```

The number of a band is the lowest result that reaches it: a move of 7 to 9 is a success with compromises or cost.

## Showing the records

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;

echo new AttributionRenderer()->html($system);              // an escaped HTML list, the licence linked
echo new AttributionRenderer()->text($system, all: true);   // the text of ATTRIBUTION.txt
```

The material is under CC BY 3.0: it may be used, adapted and shared in any medium, commercial works included, as long
as the attribution, the licence and the mention of the changes go with it, and nothing implies an endorsement by its
author.

## Testing the code that reads it

A test reads the package from its directory, without Composer's list:

```php
$system = new InstalledDataPackages(installed: [
    'tilttek/rpg-data-dungeon-world' => 'vendor/tilttek/rpg-data-dungeon-world',
])->load('tilttek/rpg-data-dungeon-world');
```
