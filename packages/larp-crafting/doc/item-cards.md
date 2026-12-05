# Item cards

A finished craft prints one card per item it gave, to hand to the player: the serial number, the item and its tags,
the craft it came from, an expiry if the game wants one, and a code the staff checks.

```php
$cards = new ItemCards(new CardSigner($secret))->issue($job, ['iron-sword' => ['metal', 'weapon']], $endOfTheGame);
```

- **Serial numbers** are drawn from the key of the craft, the item and its rank: the same craft prints the same cards
  again, so a lost card is printed anew and keeps its number. A craft prints at most 1 000 cards, each with up to 16
  tags.
- **The code** is the first 60 bits of an HMAC-SHA-256 of the serial number, the item and the expiry, under a key
  derived by HKDF-SHA-256 from the game's secret, written in 12 characters of Crockford's base 32.
- **Only a finished craft** prints cards.

## Checking a card

```php
$signer->check($serial, $item, $expiresAt, $typedCode, $clock->now()); // CardCheck::Valid, Expired or Invalid
```

The code is typed back as read: lowercase, spaces and hyphens are forgiven, and I, L and O read 1, 1 and 0. It is
compared in constant time. A card out of its shape is `Invalid`, never an exception, so a check can face what a player
types. The application rate-limits the checks.

## Replacing a secret

`new CardSigner($newSecret, [$oldSecret])` signs under the new secret and still accepts cards signed under up to four
previous ones: a secret can be replaced during a game, and dropped once the cards it signed have expired. A secret is at
least 32 bytes.
