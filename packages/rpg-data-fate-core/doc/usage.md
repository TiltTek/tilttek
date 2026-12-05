# Usage

## Loading the system

```shell
composer require tilttek/rpg-data-fate-core
```

```php
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$packages = new InstalledDataPackages();

$system = $packages->load('tilttek/rpg-data-fate-core');        // the system "fate-core" alone
$systems = $packages->systems();             // every data package installed, by the key of its system
```

`InstalledDataPackages` reads the package with the strict reader of `tilttek/rpg-systems`: a document changed after
the manifest was written, a manifest that names another package or another system is refused with an
`InvalidDocument`. The package is read again at each call; an application that loads it at each start keeps the
`Systems` it read in its cache.

## Showing the records

Every record carries the source of the package, its licence and the attribution statement the licence asks for. A
page that shows records displays that statement, which `AttributionRenderer` gives for the records it shows:

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;

echo new AttributionRenderer()->html($system);          // an escaped HTML list, the licence linked
echo new AttributionRenderer()->text($system, all: true);  // the text of ATTRIBUTION.txt
```

The material is under CC BY 3.0: it may be shared and adapted, for any purpose, as long as the attribution goes with it
and an adaptation says it was changed. The README lists how this package adapted the publisher's file.

## Testing the code that reads it

A test reads the package from its directory, without Composer's list:

```php
$system = new InstalledDataPackages(installed: [
    'tilttek/rpg-data-fate-core' => 'vendor/tilttek/rpg-data-fate-core',
])->load('tilttek/rpg-data-fate-core');
```

The package's own tests, under `tests/`, load it that way and check its records, its manifest, the publisher's file
it names and the attribution of `ATTRIBUTION.txt`, `LICENSE` and the README:

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```
