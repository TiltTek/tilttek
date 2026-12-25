# Installation

```sh
composer require tilttek/relationships
```

The package needs PHP 8.5 or later, and tilttek/player-knowledge, which it reads to know what a reader may see.

```php
use Tilttek\Relationships\Relationships;

$relationships = new Relationships($store); // your Contract\RelationshipStoreInterface
```
