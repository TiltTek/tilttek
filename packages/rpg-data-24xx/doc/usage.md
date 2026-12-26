# Usage

## Loading the system

```shell
composer require tilttek/rpg-data-24xx
```

```php
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$packages = new InstalledDataPackages();

$system = $packages->load('tilttek/rpg-data-24xx');
$systems = $packages->systems();          // every data package installed, by the key of its system
```

A document changed after the manifest was written is refused with an `InvalidDocument`. The package is read again at each
call: an application that loads it at each start keeps the `Systems` it read in its cache.

## Reading the records

```php
$system->term('skill.hacking')->names->in('en');           // "Hacking"
$system->dice('skill-d8-helped')->notation;                // "{1d8, 1d6}kh1"
$system->difficulty('outcome')->band('setback')?->number;   // 3, the lowest result of a setback
$system->difficulty('credits')->number('hardsuit');         // 3
```

The number of a band is the lowest result that reaches it: a result of 4 is a setback.

## Showing the records

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;

echo new AttributionRenderer()->html($system);              // an escaped HTML list, the licence linked
echo new AttributionRenderer()->text($system, all: true);   // the text of ATTRIBUTION.txt
```

The material is under CC BY 4.0: it may be used, adapted and shared in any medium, commercial works included, as long
as the attribution, the licence and the mention of the changes go with it, and nothing implies an endorsement by its
author.

## Testing the code that reads it

A test reads the package from its directory, without Composer's list:

```php
$system = new InstalledDataPackages(installed: [
    'tilttek/rpg-data-24xx' => 'vendor/tilttek/rpg-data-24xx',
])->load('tilttek/rpg-data-24xx');
```
