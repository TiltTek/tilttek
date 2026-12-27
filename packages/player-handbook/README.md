# tilttek/player-handbook

**A campaign's player handbook: put together from the table's pieces, versioned, and read by each player as they may.**

tilttek/player-handbook is a plain PHP library. The game master publishes editions of the handbook from the house
rules, the revealed pages of the setting, the character options and the safety tools of the table; each player reads
only what is meant for them, and sees what changed since the edition they last read.

- **Put together, not redrawn**: a section is a house rule, a page of the setting, a character option or a safety
  tool, its text as the application takes it from its source. The library keeps the text; the page or the PDF is the
  application's to render.
- **Secret by default**: a section names who reads it, every player or the ones named; a section that names no one is
  for the game master only, so no edition shows a secret by mistake.
- **Versioned editions**: each edition is numbered in turn and never changes once published; an edition that changes
  nothing, or is dated before the one in force, is refused.
- **What changed for me**: since the last edition a player read, the sections added, revised and removed, among the
  ones they may read only: a hidden section that changed never shows.
- **A link to one section**: the game master sends a player straight to a rule; who may read it is checked again each
  time, and a hidden section looks like one that does not exist.
- **Credited sources**: a section taken from another work carries its source and licence; a player's view lists the
  attributions of the sections they read, for the credits page.
- **Bounded and checked**: 200 sections per edition, 20,000 bytes per section, 100 named players per section, 10,000
  editions; no control or bidirectional characters in the text; a store that publishes an edition only right after
  the latest it keeps; fuzzed.

## Status

| Part | State |
|---|---|
| `SectionKind`, `Audience`, `Attribution`, `Section`, `Edition`: the values | Implemented and tested |
| `PlayerView`, `Changes`, `Change`, `ChangeKind`: what a player reads and what changed | Implemented and tested |
| `PlayerHandbook`: publishing, reading, links to a section, changes, the last read | Implemented and tested, fuzzed |
| `Store\InMemoryHandbookStore`: the store of the tests | Implemented and tested |
| The bundle: a Doctrine store, the handbook on screen, its PDF | Not started |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements and installing. |
| [The handbook](doc/handbook.md) | Sections, audiences, editions, what a player reads and what changed. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and when it is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests and the fuzz target. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/player-handbook
```

```php
use Tilttek\PlayerHandbook\Audience;
use Tilttek\PlayerHandbook\PlayerHandbook;
use Tilttek\PlayerHandbook\Section;
use Tilttek\PlayerHandbook\SectionKind;

$handbook = new PlayerHandbook($store);

$handbook->publish('campaign-1', [
    new Section('rest', SectionKind::HouseRules, 'Resting', 'A long rest takes a week in town.', Audience::everyone()),
    new Section('vault', SectionKind::Setting, 'The vault', 'What Ana found behind the door.', Audience::players(['ana'])),
    new Section('twist', SectionKind::Setting, 'The twist', 'The duke is the dragon.'), // the game master only
], 'gm', $clock->now());

$view = $handbook->readFor('campaign-1', 'bob'); // "Resting" only
$handbook->markRead('campaign-1', 'bob', $view->edition);
$handbook->changesFor('campaign-1', 'bob'); // what the next edition changes for Bob
```

## Requirements

PHP 8.5 or later.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
