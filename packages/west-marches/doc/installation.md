# Installation

```sh
composer require tilttek/west-marches
```

The package needs PHP 8.5 or later, and nothing else.

```php
use Tilttek\WestMarches\WestMarches;

$marches = new WestMarches($store); // your Contract\WestMarchesStoreInterface
$limited = new WestMarches($store, maxScheduledPerGameMaster: 2);
```
