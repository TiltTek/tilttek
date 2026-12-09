# tilttek/cosplay-contest

**A costume contest: divisions, registrations and waitlist, a running order drawn from a seed, jury scores, a public
vote by badge, and the awards.**

tilttek/cosplay-contest is a plain PHP library for the costume contest of a convention. The organisers declare the
divisions — beginner, intermediate, master, children, groups — and the window registrations are open in; contestants
register a solo or a group entry, with the character, the work it comes from, the music they hand in and what they
allow of their photos. A full division waitlists the next entries; a withdrawal gives the place to the first one
waiting. The running order is drawn from a seed that anyone can draw again; the jury scores on phil/proposal-review,
the public votes on phil/poll, and the awards come from both.

- **Divisions and their limits**: a capacity, a stage time, the order they go on stage in; a person part of as many
  entries as the contest allows.
- **Registrations with a waitlist**: registered or waiting, first come first; a withdrawal promotes the next one.
- **Photos with consent**: none, within the contest, or published; a minor's photos only with a guardian's consent.
- **A running order anyone can check**: drawn from a seed, each division in one block, with the stage changeover and
  the breaks; an entry moved within its division, or scratched when it does not show up.
- **A jury that never scores its own entry**: one campaign of phil/proposal-review a division, the contestants as
  authors, a grid of craftsmanship, accuracy and presentation.
- **One vote a badge**: the first vote of a badge counts, a contestant never votes for their own entry; counted by
  phil/poll.
- **Awards**: best in show, the winner and runner-up of each division, the people's choice; ties shared.
- **Checked stored forms**: versioned, every key checked, the place of each refusal named; fuzzed.
- **Worker-safe**: immutable values, stateless services.

## Status

| Part | State |
|---|---|
| `Contest`, `Division`: the contest and its divisions | Implemented and tested |
| `Entry`, `PhotoConsent`: an entry and its photos | Implemented and tested |
| `Registrations`, `Status`: registrations and the waitlist | Implemented and tested |
| `RunningOrder`, `Slot`: the running order | Implemented and tested |
| `Jury`: the campaigns of phil/proposal-review | Implemented and tested |
| `PublicVote`, `Vote`, `PublicVoteResult`: the public vote | Implemented and tested |
| `Awards`, `Award`, `AwardKind`: the awards | Implemented and tested |
| `ContestCodec`: the stored forms | Implemented and tested, fuzzed |
| The bundle: store, registration forms, judging screens, voting by QR code | Not started |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements and installing. |
| [Registrations](doc/registrations.md) | The contest, its divisions, the entries, the waitlist and the photos. |
| [The running order](doc/running-order.md) | The draw from a seed, the slots, moving and scratching an entry. |
| [The jury](doc/jury.md) | The campaigns of phil/proposal-review, the grid and the policy. |
| [The public vote](doc/public-vote.md) | The ballot, one vote a badge, and the count. |
| [Awards](doc/awards.md) | How the awards are decided from the scores and the votes. |
| [The stored forms](doc/storage.md) | The plain values registrations and a running order are kept in. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and what is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests, the fuzz target and the benchmark. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/cosplay-contest
```

```php
use Tilttek\CosplayContest\Awards;
use Tilttek\CosplayContest\Contest;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\PhotoConsent;
use Tilttek\CosplayContest\PublicVote;
use Tilttek\CosplayContest\Registrations;
use Tilttek\CosplayContest\RunningOrder;

$contest = new Contest('spring', 'Spring masquerade', [
    new Division('beginner', 'Beginner', capacity: 20),
    new Division('master', 'Master', maxStageSeconds: 180),
], $opens, $closes);

$registrations = Registrations::of($contest)->register(
    Entry::of('e-17', 'beginner', ['u-201'], 'Aloy', 'Horizon Zero Dawn')
        ->withStageSeconds(90)
        ->withMusic('upload-88')
        ->withPhotos(PhotoConsent::Public),
    $now,
);

$order = RunningOrder::draw($registrations, 'spring-2027', breakSeconds: 300);
$vote = PublicVote::onStage($order);
$count = $vote->count($votes);                 // the Vote values the application kept
$awards = Awards::decide($registrations, $standings, $count);
```

## Requirements

PHP 8.5 or later with `ext-mbstring`, phil/poll and phil/proposal-review.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
