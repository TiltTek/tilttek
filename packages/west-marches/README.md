# tilttek/west-marches

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/west-marches/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/west-marches)

**Open campaigns with several game masters and changing tables.**

tilttek/west-marches is a plain PHP library. It runs a campaign in the manner of the West Marches: no fixed table and
no single owner of the world, but a group of game masters, a board where the players put the outings they want to play,
parties that change from one outing to the next, and a report after each outing that updates the roster and uncovers
the shared map.

- **A group of game masters**: the world belongs to the group; any active game master takes an outing, hands it to
  another, or cancels it. The group always keeps one active game master, and a game master hands over what they hold
  before stepping back. Their load — outings held, outings run — is read at a glance, and an optional limit spreads it.
- **A board of outings**: a player proposes an outing with its goal and the size of its party; a game master takes it
  and sets its date; the board shows the scheduled outings by date, then the proposals waiting for a game master.
- **Changing tables**: whoever is free that day signs up a character. A character is out on one open outing at a time,
  a player brings one character, and the game master of an outing plays none in it.
- **A waiting list and levels advised**: once a party is full, others wait for a seat, and the game master chooses among
  them, seeing when each player last played; an outing may advise a range of levels, which refuses nobody.
- **A report before anything counts**: the game master who ran the outing writes what happened, what each character
  brought back — gold, levels, death —, the regions found, and notes the players do not read. The outing, the party
  and the map change at once, or not at all.
- **Even rewards**: the gold and the levels each game master has given, in total and by character, so that nobody is
  chosen for giving more.
- **A roster with its history**: each character's level, gold and status after its last outing; a character retired
  or handed to another player keeps its past outings, each with who played it then.
- **A shared map that uncovers**: regions the game masters prepare, with a secret of their own; the players see a
  region once an outing finds it, with the outing that found it first.
- **Texts that can be corrected**: the game masters fix a typo, or take out the name of a person, in a character's name,
  a region, an outing or a report; the gold, the levels and the deaths already counted never move.
- **Bounded and checked**: 50 game masters, 2,000 characters, 2,000 regions, 10,000 outings and 200 open ones per
  campaign, parties of 12, 50 characters waiting; a store that saves over the revision it read; fuzzed.

## Status

| Part | State |
|---|---|
| `GameMaster`, `Character`, `Outing`, `Signup`, `CharacterOutcome`, `OutingReport`, `Region`: the values | Implemented and tested |
| `WaitingCharacter`, `GameMasterRewards`: who waits for a seat, what each game master has given | Implemented and tested |
| `WestMarches`: the group, the roster, the board, the reports, the map and the corrections | Implemented and tested |
| `MapRegion`, `GameMasterLoad`, `Perspective`: what each one reads | Implemented and tested |
| `Store\InMemoryWestMarchesStore`: the store of the tests | Implemented and tested |
| The bundle, a package of its own: a Doctrine store, the board, the report form and the map on screen | Not started |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements and installing. |
| [Open campaigns](doc/west-marches.md) | The group of game masters, the board, the parties, the waiting list, the reports, the rewards, the roster, the map and the corrections. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and when it is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests and the fuzz target. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/west-marches
```

```php
use Tilttek\WestMarches\Character;
use Tilttek\WestMarches\CharacterOutcome;
use Tilttek\WestMarches\Outing;
use Tilttek\WestMarches\OutingReport;
use Tilttek\WestMarches\Perspective;
use Tilttek\WestMarches\Region;
use Tilttek\WestMarches\WestMarches;

$marches = new WestMarches($store);

$marches->addGameMaster('marches-1', 'member-ana');
$marches->addRegion(new Region('old-hills', 'marches-1', 'The old hills', 'Barrows and heather.', 'The dead walk here.'));
$marches->addCharacter(new Character('brienne', 'marches-1', 'member-ben', 'Brienne'));
$marches->propose(new Outing('barrow', 'marches-1', 'member-ben', 'Clear the barrow', $now, maxPlayers: 5));

$marches->signUp('barrow', 'brienne', $now);
$marches->take('barrow', 'member-ana', $saturday);
$marches->report(new OutingReport('barrow', 'member-ana', $saturday, 'The barrow is clear.', [new CharacterOutcome('brienne', gold: 40)], ['old-hills']));

$map = $marches->map('marches-1', Perspective::Players);
```

## Requirements

PHP 8.5 or later.

## Contributing

Contributions are welcome on the Tilttek monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
