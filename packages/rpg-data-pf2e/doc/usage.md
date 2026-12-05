# Usage

## Loading the system

```shell
composer require tilttek/rpg-data-pf2e
```

```php
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$packages = new InstalledDataPackages();

$system = $packages->load('tilttek/rpg-data-pf2e');        // the system "pf2e" alone
$systems = $packages->systems();                           // every data package installed, by the key of its system
```

`InstalledDataPackages` reads the package with the strict reader of `tilttek/rpg-systems`: a document changed after
the manifest was written, a manifest that names another package or another system is refused with an
`InvalidDocument`. The package is read again at each call; an application that loads it at each start keeps the
`Systems` it read in its cache.

## Reading the numbers

```php
$simple = $system->difficulty('simple');                    // method "check"
$simple->bands[1]->number;                                  // 15, the simple DC "trained"

$level = $system->difficulty('level');                      // method "level-dc"
$dc = $level->number('levels', 5);                          // 20, the DC of a level 5 task
// each band's number is the adjustment of its difficulty: "hard" is +2

$encounter = $system->difficulty('encounter');              // method "level"
$encounter->number('party-size');                           // 4
$encounter->number('budgets', 'severe');                    // 120, the XP budget of a party of four
$encounter->number('adjustments', 'severe');                // 30, for each character more or less
$encounter->number('costs', '2');                           // 80, a creature two levels above the party's

$system->dice('fortune')->notation;                         // "2d20kh1"
$system->variant('free-archetype')->names->in('en');        // "Free Archetype"
```

The costs are keyed by the creature's level minus the party's, from `-4` to `4`, as texts.

## Showing the records

Every record carries the source of the package, its licence and the ORC notice. A page that shows records displays
that notice, which `AttributionRenderer` gives for the records it shows:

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
    'tilttek/rpg-data-pf2e' => 'vendor/tilttek/rpg-data-pf2e',
])->load('tilttek/rpg-data-pf2e');
```

The package's own tests, under `tests/`, load it that way and check its records, its manifest and the notices of
`ATTRIBUTION.txt`, `LICENSE` and the README:

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```
