<!-- phil-dev source-sha256=dc2b0d32752ca86fe88f3ceb999eefe6d1275c5e4c2b3ae650142a6de49c27f9 -->
# Installation

```sh
composer require tilttek/pbp
```

Le paquet exige PHP 8.5 ou une version plus récente, et tilttek/dice, qui lance les dés écrits dans les messages.

```php
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tilttek\Pbp\PlayByPost;

$pbp = new PlayByPost($store); // your Contract\PbpStoreInterface, dice rolled with a secure engine
$seeded = new PlayByPost($store, randomizer: new Randomizer(new Mt19937(42))); // the same dice on every run, for tests
```
