# tilttek/minis-tracker

**Miniatures from the box to the shelf: bought, assembled, primed, painted and based.**

tilttek/minis-tracker is a plain PHP library. A member keeps the miniatures they bought, counts where each model of a
box stands on its way from the sprue to the shelf, keeps photos of the way, and sees how far the pile has come.

- **Bought together**: a miniature is the models bought together, a box or a blister, with the day they were bought
  and where from. A box may arrive already assembled or painted.
- **Five stages, counted**: unassembled, assembled, primed, painted, based. Each stage counts its models, which always
  add up to the box; models move forward together, or back, a model stripped of its paint for instance.
- **The pile as progress**: the share of the models painted, and the share of the work done, where every stage
  reached counts — assembling a box moves the pile on too. The history of the moves tells how many models were
  painted this month.
- **Photos of the way**: a photo for a stage, kept where the application stores it, with whose work it shows.
- **Linked, never copied**: a miniature names its tilttek/wargame-army army and its tilttek/paint-recipes recipes by
  their identifiers; no catalogue under licence is copied.
- **The owner's own**: only the owner changes a miniature, adds its photos and reads its history; others see a
  miniature and its photos once it is shared. Nothing ranks members against each other.
- **Bounded and checked**: 10,000 miniatures per member, 1,000 models per miniature, 50 photos and 20 recipes per
  miniature; a store that saves a miniature over the revision it read; fuzzed.

## Status

| Part | State |
|---|---|
| `Stage`, `Progress`, `Miniature`, `Photo`, `StageChange`: the values | Implemented and tested |
| `MinisTracker`: adding, moving, linking, sharing, photos, progress and history | Implemented and tested, fuzzed |
| `Store\InMemoryMinisStore`: the store of the tests | Implemented and tested |
| The bundle: a Doctrine store, the collection on screen, the photos uploaded | Not started |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements and installing. |
| [The collection](doc/collection.md) | Miniatures, stages, progress, history, photos, links and sharing. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and when it is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests and the fuzz target. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/minis-tracker
```

```php
use Tilttek\MinisTracker\Miniature;
use Tilttek\MinisTracker\MinisTracker;
use Tilttek\MinisTracker\Stage;

$tracker = new MinisTracker($store);

$tracker->add(new Miniature('box-1', 'member-ana', 'Skeleton warriors', 20, new DateTimeImmutable('2026-11-20')));
$tracker->move('box-1', Stage::Unassembled, Stage::Primed, 10, $today, 'member-ana');
$tracker->move('box-1', Stage::Primed, Stage::Painted, 4, $today, 'member-ana');

$tracker->progress('member-ana', 'member-ana')->percentDone(); // 30
$tracker->reached('member-ana', Stage::Painted, $firstOfMonth, $firstOfNextMonth, 'member-ana'); // 4
```

## Requirements

PHP 8.5 or later.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
