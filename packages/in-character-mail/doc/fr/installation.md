<!-- phil-dev source-sha256=1bc6c8070b2cfcbab47cf9ee7b1462c59f77910bcca9b0002cba18f3b3e9bb2f -->
# Installation

```sh
composer require tilttek/in-character-mail
```

Le paquet demande PHP 8.5 ou plus récent, avec mbstring, qui compare la solution d'un chiffre sans tenir compte de la
casse.

```php
use Tilttek\InCharacterMail\InCharacterMail;

$mail = new InCharacterMail($store); // your Contract\MailStoreInterface, no cipher
$withCiphers = new InCharacterMail($store, [$caesar, $vigenere]); // your Contract\GameCipherInterface
```
