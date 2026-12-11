# Installation

```sh
composer require tilttek/in-character-mail
```

The package needs PHP 8.5 or later, with mbstring, which compares the solution of a cipher without its case.

```php
use Tilttek\InCharacterMail\InCharacterMail;

$mail = new InCharacterMail($store); // your Contract\MailStoreInterface, no cipher
$withCiphers = new InCharacterMail($store, [$caesar, $vigenere]); // your Contract\GameCipherInterface
```
