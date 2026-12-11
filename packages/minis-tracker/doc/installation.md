# Installation

```sh
composer require tilttek/minis-tracker
```

The package needs PHP 8.5 or later, and no other package.

```php
use Tilttek\MinisTracker\MinisTracker;

$tracker = new MinisTracker($store); // your Contract\MinisStoreInterface
```
