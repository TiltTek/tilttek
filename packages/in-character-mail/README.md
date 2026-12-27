# tilttek/in-character-mail

**Letters written in character between sessions, read by the game master.**

tilttek/in-character-mail is a plain PHP library. Between two sessions of a campaign, the characters write to each
other and to the characters of the game master; a letter takes days of the campaign to arrive, may be stopped on its
way, and the game master reads every one of them.

- **Letters signed by the character**: a correspondent writes as the character they play, linked to its sheet, to
  other correspondents and to the characters of the game master, by name. The game master writes as any character it
  voices. A letter answers another the writer received.
- **Days of the campaign to arrive**: the campaign counts its own days, and a letter written on one arrives the days
  the campaign sets later — three by default. The game master moves the story on, never back, and the letters due
  arrive.
- **The game master reads everything, and says so**: a letter is refused unless its writer was shown, before sending,
  that the game master reads every letter. The game master sees each letter as it truly stands.
- **The letters awaiting an answer**: the game master lists the letters to its characters it has not answered yet, and
  files one as read, without an answer.
- **Intercepted, delayed or lost**: the game master may stop a letter on its way, by the hand of another character
  who then reads it, release it later, delay or hasten it, or lose it. Its writer keeps the day it was due and never
  learns what became of it.
- **Seals**: a sealed letter opened on its way arrives with its seal broken, and its recipient sees it.
- **Letters in cipher**: a letter written in a game cipher reaches its recipient as the text in cipher, until they solve
  it; the ciphers come from the application, through `Contract\GameCipherInterface`.
- **Bounded and checked**: 50 correspondents and 10,000 letters per campaign, 20 recipients per letter; a store that
  saves a campaign or a letter over the revision it read; fuzzed.

## Status

| Part | State |
|---|---|
| `Campaign`, `Correspondent`, `Letter`, `Interception`, `LetterView`: the values | Implemented and tested |
| `InCharacterMail`: correspondents, sending, inbox and outbox, letters awaiting an answer, opening, ciphers, interception, delays and losses | Implemented and tested, fuzzed |
| `Contract\GameCipherInterface`: the game ciphers the application gives | Implemented and tested |
| `Store\InMemoryMailStore`: the store of the tests | Implemented and tested |
| The bundle: a Doctrine store, the letters on screen, the notification of a letter arrived | Not started |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements and installing. |
| [In-character mail](doc/mail.md) | Campaigns and correspondents, sending, the days of delivery, who reads what, seals, ciphers, interception. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and when it is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests and the fuzz target. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/in-character-mail
```

```php
use Tilttek\InCharacterMail\Campaign;
use Tilttek\InCharacterMail\Correspondent;
use Tilttek\InCharacterMail\InCharacterMail;

$mail = new InCharacterMail($store);

$mail->createCampaign(new Campaign('long-winter', 'member-ana', 'The long winter', today: 120));
$mail->enrol(new Correspondent('long-winter', 'member-ben', 'sheet-brienne', 'Brienne'), 'member-ana');
$mail->enrol(new Correspondent('long-winter', 'member-cy', 'sheet-corin', 'Corin'), 'member-ana');

// The form told Ben, before he sent it, that the game master reads every letter.
$mail->send('letter-1', 'long-winter', 'member-ben', 'The pass', 'The pass is closed.', $now, true, ['member-cy']);

$mail->advanceTo('long-winter', 123, 'member-ana');
$inbox = $mail->inbox('long-winter', 'member-cy');
```

## Requirements

PHP 8.5 or later, with mbstring.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
