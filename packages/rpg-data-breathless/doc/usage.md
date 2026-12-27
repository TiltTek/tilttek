# Usage

## Loading the system

```shell
composer require tilttek/rpg-data-breathless
```

```php
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$packages = new InstalledDataPackages();

$system = $packages->load('tilttek/rpg-data-breathless');
$systems = $packages->systems();          // every data package installed, by the key of its system
```

A document changed after the manifest was written is refused with an `InvalidDocument`. The package is read again at each
call: an application that loads it at each start keeps the `Systems` it read in its cache.

## Reading the records

```php
$system->term('skill.bash')->names->in('en');              // "Bash"
$system->dice('grit')->notation;                           // "1d12"
$system->difficulty('loot')->band('item')?->number;        // 5, the lowest result that finds an Item
$system->difficulty('ratings')->number('ladder');          // [4, 6, 8, 10, 12]
```

The number of a band is the lowest result that reaches it: a Check of 4 is a success with a reduced effect.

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
    'tilttek/rpg-data-breathless' => 'vendor/tilttek/rpg-data-breathless',
])->load('tilttek/rpg-data-breathless');
```
