# Usage

## Loading the system

```shell
composer require tilttek/rpg-data-charge
```

```php
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$packages = new InstalledDataPackages();

$system = $packages->load('tilttek/rpg-data-charge');
$systems = $packages->systems();          // every data package installed, by the key of its system
```

A document changed after the manifest was written is refused with an `InvalidDocument`. The package is read again at each
call: an application that loads it at each start keeps the `Systems` it read in its cache.

## Reading the records

```php
$system->term('action.sneak')->names->in('en');                // "Sneak"
$system->dice('pool-2')->notation;                             // "2d6kh1"
$system->difficulty('outcome')->band('partial')?->number;      // 4, the lowest result of a partial success
$system->difficulty('consequence-rating')->number('high');     // 3
$system->difficulty('clock')->number('sizes');                 // [4, 6, 8]
```

A pool keeps its highest die; without dice, two are rolled and the lowest is kept. `pool-4` is the largest pool of a
starting character: two action dots and two bonus dice. A larger pool is written the same way, `5d6kh1`. A second 6 is a
critical success, never with `pool-0`: `critical-sixes` gives that number, which the application counts among the dice
rolled.

## Showing the records

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;

echo new AttributionRenderer()->html($system);              // an escaped HTML list, the licence linked
echo new AttributionRenderer()->text($system, all: true);   // the text of ATTRIBUTION.txt
```

The material is under CC BY 4.0, and what comes from Blades in the Dark under CC BY 3.0: it may be used, adapted and
shared in any medium, commercial works included, as long as both credits, the licences and the mention of the changes go
with it, and nothing implies an endorsement by the authors.

## Testing the code that reads it

A test reads the package from its directory, without Composer's list:

```php
$system = new InstalledDataPackages(installed: [
    'tilttek/rpg-data-charge' => 'vendor/tilttek/rpg-data-charge',
])->load('tilttek/rpg-data-charge');
```
