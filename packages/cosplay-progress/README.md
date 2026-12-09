# tilttek/cosplay-progress

**A step-by-step log of a costume in progress: dated photos, budget and expenses, a stash of materials, the convention
it is due for; private by default.**

tilttek/cosplay-progress is a plain PHP library for the makers of a costume. A project names the character and the
work it comes from, and the reference the maker follows; its steps — patterning the cape, sealing the foam, styling
the wig — are planned, started and done, each with its notes and its dated photos. The project counts the money it
spends against its budget, takes its material from the maker's stash, and counts the days left before the convention
it is due for. Once every step is done, the project is finished, and links to the entry of tilttek/cosplay-contest it
goes on stage as; the photos of its steps are what a contest asks to judge the craftsmanship.

- **Steps with dated photos**: planned, in progress, done, reopened; 200 steps, 50 photos a step.
- **A timeline**: every photo in the order it was taken, and the photos of the steps done for a contest.
- **A budget**: its currency, the amount planned or none, the expenses, what remains, over budget or not.
- **A stash of materials**: shared by the projects of one maker, restocked and taken in whole units.
- **A convention to be ready for**: the days left, late once it is due and the costume is not finished.
- **Private by default**: the owner always, the owner's friends or everyone only when the owner says so; no streak,
  no reminder to post.
- **A finished project stays as it was**: only who sees it, its reference and its contest entry still change.
- **Checked stored forms**: versioned, every key checked, the place of each refusal named; fuzzed.
- **Worker-safe**: immutable values, a stateless codec.

## Status

| Part | State |
|---|---|
| `Project`, `Step`, `StepStatus`, `Photo`, `Visibility`, `Progress`: the log | Implemented and tested |
| `Budget`, `Expense`: the money | Implemented and tested |
| `Stash`, `Material`, `MaterialUse`: the materials | Implemented and tested |
| `Target`: the convention | Implemented and tested |
| `ProgressCodec`: the stored forms | Implemented and tested, fuzzed |
| The bundle: store, pages of a project, photo upload, the link to a contest entry | Not started |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements and installing. |
| [Projects and steps](doc/projects.md) | A project, its steps and photos, who sees it, the timeline, finishing it. |
| [Budget and stash](doc/budget-and-stash.md) | The budget and the expenses, the stash and the material a step takes. |
| [The stored forms](doc/storage.md) | The plain values a project and a stash are kept in. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and what is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests, the fuzz target and the benchmark. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/cosplay-progress
```

```php
use Tilttek\CosplayProgress\Budget;
use Tilttek\CosplayProgress\Expense;
use Tilttek\CosplayProgress\MaterialUse;
use Tilttek\CosplayProgress\Photo;
use Tilttek\CosplayProgress\Project;
use Tilttek\CosplayProgress\Step;
use Tilttek\CosplayProgress\Target;

$project = Project::start('aloy', 'u-201', 'Aloy', 'Horizon Zero Dawn')
    ->withBudget(new Budget('CAD', 45_000))                    // 450.00 CAD
    ->aimingAt(new Target('otakuthon-2027', 'Otakuthon 2027', $deadline))
    ->addStep(Step::of('bow', 'The bow'))
    ->addStep(Step::of('armour', 'The armour'))
    ->startStep('bow', $now)
    ->addPhoto('bow', new Photo('upload-12', $now, 'Foam core'))
    ->spend(new Expense('x1', 'EVA foam', 3_999, $now, 'bow'));

[$project, $stash] = $project->useFrom($stash, new MaterialUse('eva-10mm', 'bow', 2));

$project->progress()->percent();   // 0: no step done yet
$project->remaining();             // 41001
$project->daysLeft($now);          // whole days before the convention
```

## Requirements

PHP 8.5 or later with `ext-mbstring`.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
