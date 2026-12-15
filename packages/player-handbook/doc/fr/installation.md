<!-- phil-dev source-sha256=d13256dbde66c4e767f478afceedc8b760a549fa4563e56ab32db82587fb47cd -->
# Installation

```sh
composer require tilttek/player-handbook
```

Le paquet exige PHP 8.5 ou une version plus récente, et aucun autre paquet.

```php
use Tilttek\PlayerHandbook\PlayerHandbook;

$handbook = new PlayerHandbook($store); // your Contract\HandbookStoreInterface
```
