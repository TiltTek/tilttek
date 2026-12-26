# Usage

## Loading the system

```shell
composer require tilttek/rpg-data-boundless
```

```php
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$packages = new InstalledDataPackages();

$system = $packages->load('tilttek/rpg-data-boundless');
$systems = $packages->systems();          // every data package installed, by the key of its system
```

A document changed after the manifest was written is refused with an `InvalidDocument`. The package is read again at each
call: an application that loads it at each start keeps the `Systems` it read in its cache.

## Reading the records

```php
$system->attribute('willpower')->maximum;                   // 6
$system->dice('pool-p4')->notation;                         // "4d6>=5", the Hits of a Pool P4
$system->difficulty('position')->band('good')?->number;     // 4, the lowest face that is a Hit
$system->difficulty('enemy')->number('maximum', 'weak');    // 5 Hit Points
```

The number of a band of `check` is the fewest Hits that reach it, and that of `position` the lowest face that is a Hit.

## Showing the records

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;

echo new AttributionRenderer()->html($system);              // an escaped HTML list, the licence linked
echo new AttributionRenderer()->text($system, all: true);   // the text of ATTRIBUTION.txt
```

The material is under the ORC License: it may be used, adapted and shared in any medium, as long as the ORC notice and
the attribution go with it, nothing implies an endorsement by the licensor, and the rules and numbers an adaptation
adds are offered under the same licence. A work that uses these records also states how it wishes to be credited and
which of its elements are Reserved Material; the README of this package shows those notices.

## Testing the code that reads it

A test reads the package from its directory, without Composer's list:

```php
$system = new InstalledDataPackages(installed: [
    'tilttek/rpg-data-boundless' => 'vendor/tilttek/rpg-data-boundless',
])->load('tilttek/rpg-data-boundless');
```
