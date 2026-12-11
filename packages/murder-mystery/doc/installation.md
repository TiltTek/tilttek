# Installation

```sh
composer require tilttek/murder-mystery
```

The package needs PHP 8.5 or later, and tilttek/puzzle-builder, whose scenario a mystery becomes.

```php
use Tilttek\MurderMystery\MurderMystery;

$mysteries = new MurderMystery($store); // your Contract\MysteryStoreInterface
```
