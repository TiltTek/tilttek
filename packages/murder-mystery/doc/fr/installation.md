<!-- phil-dev source-sha256=2d49e47caf53a7b93b38b987f08fe3795bf2b497a1f684a0ea3a6b25205ff417 -->
# Installation

```sh
composer require tilttek/murder-mystery
```

Le paquet demande PHP 8.5 ou plus récent, et tilttek/puzzle-builder, dont un mystère devient un scénario.

```php
use Tilttek\MurderMystery\MurderMystery;

$mysteries = new MurderMystery($store); // your Contract\MysteryStoreInterface
```
