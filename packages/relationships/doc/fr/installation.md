<!-- phil-dev source-sha256=68900e9e1a82978580abf72ed77dbdb3a8f1ae076b4d94e2d2e0b66e15896226 -->
# Installation

```sh
composer require tilttek/relationships
```

Le paquet exige PHP 8.5 ou une version plus récente, et tilttek/player-knowledge, qu'il lit pour savoir ce qu'un
lecteur peut voir.

```php
use Tilttek\Relationships\Relationships;

$relationships = new Relationships($store); // your Contract\RelationshipStoreInterface
```
