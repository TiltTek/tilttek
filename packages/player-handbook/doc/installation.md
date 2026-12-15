# Installation

```sh
composer require tilttek/player-handbook
```

The package needs PHP 8.5 or later, and no other package.

```php
use Tilttek\PlayerHandbook\PlayerHandbook;

$handbook = new PlayerHandbook($store); // your Contract\HandbookStoreInterface
```
