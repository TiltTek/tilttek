<!-- phil-dev source-sha256=f4cfbdbee6285ca16dbcd0716d55a196f8ed4edf5c32cf36e5b1f0ba5bc3dd53 -->
# Installation

```sh
composer require tilttek/minis-tracker
```

Le paquet demande PHP 8.5 ou plus récent, et aucun autre paquet.

```php
use Tilttek\MinisTracker\MinisTracker;

$tracker = new MinisTracker($store); // your Contract\MinisStoreInterface
```
