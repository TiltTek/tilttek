# The collection

## Miniatures

A `Miniature` is the models a member bought together: a box, a blister, a single model. It keeps its owner, its name,
how many models it holds (1 to 1,000), the day it was bought and, if the owner says, where from or who gave it.

```php
$tracker->add(new Miniature('box-1', 'member-ana', 'Skeleton warriors', 20, new DateTimeImmutable('2026-11-20'), source: 'The game shop'));
```

Its models start on their sprue. A box bought already assembled or painted starts where it stands:

```php
new Miniature('box-2', 'member-ana', 'Painted dragon', 1, $bought, new Progress(['painted' => 1]));
```

`remove()` forgets a miniature sold, given away or never to be counted again, with its photos and its history.

## Stages

`Stage` lists the five stages in the order a hobbyist goes through them: `Unassembled`, `Assembled`, `Primed`,
`Painted`, `Based`. A model counts as painted from `Painted` on, its base done or not.

`move()` moves models of a miniature from one stage to another, on a day: forward, several stages at once, or back, a
model stripped of its paint for instance. The models at each stage always add up to the models of the miniature; a
move of more models than stand at a stage is refused, and nothing is kept.

```php
$tracker->move('box-1', Stage::Unassembled, Stage::Primed, 10, $today, 'member-ana');
```

## Progress

`Progress` counts the models at each stage, of a miniature (`Miniature::$progress`) or of a collection
(`MinisTracker::progress()`). It reads the pile as the way already made:

- `percentPainted()`: the share of the models painted, rounded down, so that 100 means every one is;
- `percentDone()`: the share of the work done, where each model counts the stages it went through out of the four
  from its sprue to its base. Twenty models, ten primed and four painted: (10 × 2 + 4 × 3) / (20 × 4), 40 %.

## History

Each move is kept as a `StageChange`. `history()` gives the owner's changes from one instant to another, the second
left out; `reached()` counts the models brought to a stage or past it in that time, less the ones taken back below it —
the models painted this month, for `Stage::Painted`. The history is the owner's only, even of a shared miniature.

## Photos

A `Photo` shows a miniature at a stage. The library keeps where the application stored the image — a key of its
storage or an address, up to 2,048 bytes — never the image, and who took it, so that a shared photo always says whose
work it shows. A miniature has 50 photos at most.

## Army and recipes

`link()` names the tilttek/wargame-army army of a miniature and its tilttek/paint-recipes recipes, up to 20, by their
identifiers; `null` and an empty list unlink them. The library copies nothing from an army list or a catalogue under
licence: the application reads the army and the recipes from their own packages.

## Who sees what

A collection is its owner's own. Only the owner moves, links, shares or removes a miniature and adds or removes its
photos. Another member sees a miniature and its photos only once `share()` showed them; to them, a miniature not
shared does not exist, and `MiniatureNotFound` says so. `progress()` of another member counts only what they shared.
Nothing in the library ranks members against each other.
