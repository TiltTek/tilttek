# Installation

```sh
composer require tilttek/pbp
```

The package needs PHP 8.5 or later, and tilttek/dice, which rolls the dice written in the posts.

```php
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tilttek\Pbp\PlayByPost;

$pbp = new PlayByPost($store); // your Contract\PbpStoreInterface, dice rolled with a secure engine
$seeded = new PlayByPost($store, randomizer: new Randomizer(new Mt19937(42))); // the same dice on every run, for tests
```
