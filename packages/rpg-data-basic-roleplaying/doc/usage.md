# Usage

## Loading the system

```shell
composer require tilttek/rpg-data-basic-roleplaying
```

```php
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$packages = new InstalledDataPackages();

$system = $packages->load('tilttek/rpg-data-basic-roleplaying');
$systems = $packages->systems();          // every data package installed, by the key of its system
```

A document changed after the manifest was written is refused with an `InvalidDocument`. The package is read again at each
call: an application that loads it at each start keeps the `Systems` it read in its cache.

## Reading the records

```php
$system->term('skill.climb')->names->in('en');                      // "Climb"
$system->dice('size-and-intelligence')->notation;                   // "2d6+6"
$system->difficulty('skill-base-chance')->number('climb');          // 40
$system->difficulty('damage-modifier')->band('plus-1d4')?->number;  // 25
```

A roll of 1d100 equal to or under the rating succeeds. A base chance that depends on a characteristic, such as DEX×2
for Dodge, is in the description of the skill, not in `skill-base-chance`.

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
    'tilttek/rpg-data-basic-roleplaying' => 'vendor/tilttek/rpg-data-basic-roleplaying',
])->load('tilttek/rpg-data-basic-roleplaying');
```
