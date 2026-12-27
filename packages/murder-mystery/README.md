# tilttek/murder-mystery

**Murder mystery parties: roles, booklets by round, clues, accusations and the reveal.**

tilttek/murder-mystery is a plain PHP library. A host runs an evening of a murder mystery script: the guests pick their
roles, each round opens a part of every booklet and its clues, the host hands out the clues the script leaves to them,
then every guest names the culprit before the host reveals the solution.

- **A script**: the characters, each with what every guest knows of them and a booklet cut into rounds; the clues; the
  weapons and motives a guest may name; the solution. A character may be optional, so that the evening starts without
  it.
- **Roles by wish**: each guest picks the role they want, never one handed out by gender; from their wishes, the
  library suggests a cast, first wishes first, which the host keeps or changes.
- **Latecomers and replacements**: during the evening, the host gives a latecomer an optional role still free, or the
  role of a guest who left to a newcomer, who reads that role alone.
- **Booklets by round**: each round opens the next part of every booklet at the host's signal; the host prints every
  booklet whole before the evening.
- **A guide for the host**: an opening to read aloud, and for each round what happens and when to move on, without the
  solution.
- **Clues on cue**: a clue comes as its round opens, or when the host hands it out, to every guest or to the player of
  one character.
- **The accusation, then the reveal**: every guest names the culprit, and the weapon and the motive when the script
  asks; they may change their mind until the host reveals the solution and whose accusation was right.
- **On tilttek/puzzle-builder**: a mystery is a puzzle-builder scenario whose finale is the accusation, opened by the
  host; the riddles of the evening, a coded letter or a locked box, are puzzles of the same scenario.
- **Each guest their own**: a guest reads only their own booklet and the clues they received; nobody sees another's
  accusation, nor the solution, before the reveal; a member who takes no part in a party does not see it exists.
- **Bounded and checked**: 10 rounds, 50 characters, 200 clues and 50 weapons and motives per mystery; a store that
  saves a party over the revision it read; fuzzed.

## Status

| Part | State |
|---|---|
| `Character`, `Clue`, `Accusation`, `HostGuide`, `Mystery`: the script | Implemented and tested |
| `Party`, `PartyStage`, `Booklet`, `Reveal`: the evening | Implemented and tested |
| `MurderMystery`: casting, latecomers and replacements, rounds, clues, accusations and the reveal | Implemented and tested, fuzzed |
| `Store\InMemoryMysteryStore`: the store of the tests | Implemented and tested |
| The bundle: a Doctrine store, the booklets on screen and in print | Not started |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements and installing. |
| [The evening](doc/evening.md) | The script, the casting, the rounds, the clues, the accusations and the reveal. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and when it is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests and the fuzz target. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/murder-mystery
```

```php
use Tilttek\MurderMystery\Accusation;
use Tilttek\MurderMystery\MurderMystery;
use Tilttek\MurderMystery\Party;

$mysteries = new MurderMystery($store);
$mysteries->addMystery($manor); // a Mystery: characters, clues, weapons, motives and the solution

$mysteries->plan(new Party('evening', 'manor', 'host'));
$mysteries->cast('evening', 'ana', 'cook', 'host');
$mysteries->cast('evening', 'bob', 'butler', 'host');
$mysteries->start('evening', 'host');

$mysteries->booklet('evening', 'ana', 'ana')->parts; // the first part of the cook's booklet
$mysteries->nextRound('evening', 'host');            // after the last round, the accusations open

$mysteries->accuse('evening', new Accusation('cook', 'rope', 'revenge'), 'bob');
$mysteries->reveal('evening', 'host')->rightGuests(); // ['bob']
```

## Requirements

PHP 8.5 or later, and tilttek/puzzle-builder.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
