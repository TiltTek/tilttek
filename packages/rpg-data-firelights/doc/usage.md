# Usage

## Loading the system

```shell
composer require tilttek/rpg-data-firelights
```

```php
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$packages = new InstalledDataPackages();

$system = $packages->load('tilttek/rpg-data-firelights');
$systems = $packages->systems();          // every data package installed, by the key of its system
```

A document changed after the manifest was written is refused with an `InvalidDocument`. The package is read again at each
call: an application that loads it at each start keeps the `Systems` it read in its cache.

## Reading the records

```php
$system->term('curse.talon')->names->in('en');          // "Talon"
$system->dice('action')->notation;                      // "2d6"
$system->difficulty('curse')->number('talon');          // 13
$system->difficulty('approaches')->number('starting');  // [2, 1, 0]
```

A score is compared with two cards drawn, not with a fixed number: `cards` gives the value of the figures and of the
ace.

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
    'tilttek/rpg-data-firelights' => 'vendor/tilttek/rpg-data-firelights',
])->load('tilttek/rpg-data-firelights');
```
