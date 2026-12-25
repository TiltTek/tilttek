<!-- phil-dev source-sha256=a30ae310e7320800289ebdbca7c89eb1bc16ac3d70ac56865031d8c15052a318 -->
# Installation

```sh
composer require tilttek/west-marches
```

Le paquet demande PHP 8.5 ou plus récent, et rien d'autre.

```php
use Tilttek\WestMarches\WestMarches;

$marches = new WestMarches($store); // your Contract\WestMarchesStoreInterface
$limited = new WestMarches($store, maxScheduledPerGameMaster: 2);
```
