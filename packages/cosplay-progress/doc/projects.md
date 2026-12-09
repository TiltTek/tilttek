# Projects and steps

## A project

`Project::start()` opens the log of one costume: its identifier, its owner, the character and the work it comes from.
It starts private, without budget, convention or steps.

```php
$project = Project::start('aloy', 'u-201', 'Aloy', 'Horizon Zero Dawn')
    ->withReference('https://example.com/aloy-reference.png')
    ->aimingAt(new Target('otakuthon-2027', 'Otakuthon 2027', $deadline));
```

Every change gives a new project and leaves the one before as it was. Identifiers are 1 to 64 ASCII letters, digits,
`.`, `_` or `-`, from a letter or a digit; the character and the work are one line of 200 characters at most; the
reference, an address or an upload, one line of 500.

## Steps

A step is planned when it is added, in the order the maker lists them, 200 at most.

```php
$project = $project
    ->addStep(Step::of('bow', 'The bow'))
    ->addStep(Step::of('wig', 'The wig'))
    ->startStep('bow', $now)                 // planned → in progress
    ->completeStep('bow', $later)            // → done
    ->completeStep('wig', $later)            // a planned step done starts at the same instant
    ->reopenStep('wig')                      // done → in progress, to take it up again
    ->withStepNotes('wig', "Heat-styled.\nNeeds more spray.");
```

| From | `startStep()` | `completeStep()` | `reopenStep()` |
|---|---|---|---|
| Planned | In progress | Done | Refused |
| In progress | Refused | Done | Refused |
| Done | Refused | Refused | In progress |

A step is not done before it started. Instants are kept in UTC. Notes run on as many lines as they need, 4 000
characters at most.

## Photos

`addPhoto()` adds a dated photo to a step, 50 a step: the upload the application keeps, the instant it was taken, and
a caption or none.

```php
$project = $project->addPhoto('bow', new Photo('upload-12', $takenAt, 'Foam core sealed'));

$project->timeline();      // [['step' => 'bow', 'photo' => Photo], …] in the order the photos were taken
$project->buildPhotos();   // the photos of the steps done, in the order they were taken
```

Photos taken at the same instant stay in the order of their steps. `buildPhotos()` gives what a costume contest asks
to judge the craftsmanship of an entry.

## Who sees a project

| `Visibility` | Who sees the project |
|---|---|
| `Private`, the default | Its owner. |
| `Friends` | Its owner, and the members the application says are friends of the owner. |
| `Public` | Everyone, a visitor not signed in included. |

```php
$project->isVisibleTo($viewerId, friend: $friends->are($owner, $viewerId));
$project->isVisibleTo(null);    // a visitor not signed in
```

The library does not publish anything and never asks to: no streak, no reminder to post.

## Progress and the convention

```php
$project->progress()->percent();   // the share of the steps done, rounded down
$project->progress()->isComplete();
$project->daysLeft($now);          // whole days before the deadline, negative once it has passed; null without one
$project->isLate($now);            // due or passed, and not finished
```

## Finishing

`finish()` closes a project whose steps are all done. A finished project does not change anymore, except who sees it,
its reference, and the entry of tilttek/cosplay-contest it is registered as.

```php
$project = $project->finish($now)->withContestEntry('e-17')->withVisibility(Visibility::Public);
```

The contest entry may also be given before the project is finished: contests open their registrations months ahead.
