# Sets of badges

A set brings badges together to be completed: the site's own, a season's, a convention's. Its completion is kept by
`tilttek/sets`, the neutral brick that collections and sticker sheets use too: a completion is recorded once, with the
version of the set it was earned under, and stays.

## Declaring a set

A badge names its set; the catalog declares the set, with its version, whether it is additional, and the tiers and
rewards of `tilttek/sets`.

```php
use Tilttek\Badges\{Badge, BadgeSet, Catalog};
use Tilttek\Sets\{Reward, Tier};

$catalog = new Catalog([
    new Badge('first-game', 'badges.first_game', $criterion, set: 'season-1'),
    new Badge('ten-games', 'badges.ten_games', $other, set: 'season-1'),
    new Badge('booth', 'badges.booth', $manual, set: 'convention-2026'),
], [
    new BadgeSet('season-1', version: 1, tiers: [new Tier('half', required: 1)], rewards: [new Reward('points', 'xp', 50)]),
    new BadgeSet('convention-2026', additional: true),
]);
```

From plain values, the sets come third:

```php
$catalog = Catalog::fromArray([
    'first-game' => ['set' => 'season-1', 'criterion' => ['first' => ['verbs' => ['game.played']]]],
    'booth' => ['set' => 'convention-2026', 'criterion' => ['manual' => true]],
], 'America/Toronto', [
    'season-1' => ['version' => 1, 'tiers' => [['code' => 'half', 'required' => 1]], 'rewards' => [['kind' => 'points', 'reference' => 'xp', 'quantity' => 50]]],
    'convention-2026' => ['additional' => true],
]);
```

A badge that names a set the catalog does not declare is refused, and so is a set whose tiers do not hold together.
`Catalog::sets()`, `set()`, `inSet()` and `definition()` read them back.

## What a set requires

The definition of a set holds its published badges, in the catalog's order: an archived badge is no longer required,
and a draft is not yet. A set left with no published badge has no definition.

Any change of these badges — a badge added, archived or published — changes the set, and takes a new version. A
version, once defined, is never rewritten: `BadgeSets::define()` throws `Tilttek\Sets\Exception\DefinitionConflict`
when a set changed under the same version. A member who completed an earlier version keeps their completion; the
progress says so, for the site to invite them to complete the new badges.

## Defining and recording

```php
use Tilttek\Badges\{BadgeSets, SetRecorder};
use Tilttek\Sets\Sets;

$badgeSets = new BadgeSets($catalog, new Sets($definitions, $completions, $clock, $dispatcher), $awards);
$badgeSets->define();                                  // once the catalog changed, at deployment

$projection = new BadgeProjection($evaluator, $progress, $awards, new SetRecorder($badgeSets, $observer));
```

`SetRecorder` is an `AwardObserver`: each time the projection awards a published badge of a set, it tells the
observer it wraps, then records the set. The completion and the tiers reached are told by the events of
`tilttek/sets`, `SetCompleted` and `TierReached`, with the rewards declared; the application grants them in idempotent
handlers. An award made by hand is told to no observer: call `BadgeSets::record()` after it.

| Method | Returns |
|---|---|
| `define()` | How many versions were new |
| `progress($member, $set)` | Where the member stands in the set, recording nothing |
| `record($member, $set)` | The same, with the completion and the tiers reached for the first time recorded |
| `overview($member)` | The progress in every set that holds a published badge, by code; a set whose badges are all hidden and not earned is left out |
| `completed($member)` | Whether the member completed every set that is not additional, once |

## Hidden badges

A progress may be sent as it is to the member it is about: it never holds the code of a hidden badge they have not
earned. `SECRET-1`, `SECRET-2`… stand for these badges in `$evaluation->missing` and in the members of
`$evaluation->set`, so that the count, the percentage and the tiers stay those of the set. `BadgeSets::isSecret()` tells
them apart: no badge of the catalog has such a code, so leave them out before you look one up.

```php
$toEarn = array_filter($progress->evaluation->missing, static fn (string $code): bool => !BadgeSets::isSecret($code));
```

## Additional sets

An additional set — new content, an event, a convention — is completed on its own and does not count in the
completion of the catalog: `completed()` leaves it out. A catalog with no other set is never completed.
