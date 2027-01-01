# Recording activity

## An activity

An `Activity` is a fact: *this member made this gesture, on this object, at this moment*.

| Part | Type | Rule |
|---|---|---|
| `key` | `IdempotencyKey` | 1 to 255 bytes, no whitespace or control characters |
| `member` | `ResourceReference` | The member, as the application references it: `member:44` |
| `verb` | `Verb` | Lower-case segments of letters, digits and `_`, each starting with a letter, joined by dots; at most 128 bytes |
| `occurredAt` | `DateTimeImmutable` | When the gesture happened, which is not always when it is recorded; between the years 1970 and 9999, in UTC |
| `object` | `?ResourceReference` | What the gesture was about — a game, a comment, an order, another member — or nothing |
| `quantity` | `int` | How much of the gesture: one game, three pages, an order of 42; from 1 to 1 000 000 000 |
| `context` | `Context` | Up to 16 named integers, booleans or strings of at most 100 bytes, which the rules may read |

```php
use Tilttek\Activity\Activity;

$activity = Activity::of(
    key: 'order:2026-0193:paid',
    member: 'member:44',
    verb: 'order.paid',
    occurredAt: $paidAt,
    object: 'order:2026-0193',
    quantity: 42,
    context: ['channel' => 'web', 'first_order' => true],
);
```

`Activity::of()` takes plain values; the constructor takes the value objects.

**An activity carries no text of the member.** A comment is the activity's object, by reference, and the context
holds facts the application sets — a game system, a level, a flag —, never what the member typed. This keeps the
journal out of the way of a moderation or an edit, and keeps its export short.

## The idempotency key

**The same key counts once.** Recording an activity whose key is already in the journal returns the entry already
there, with `Appended::$new` false, and tells no observer of a new entry — only those that keep a checkpoint are handed
it again, below. Build the key from what makes the gesture unique, never from
the time it is recorded:

| Gesture | A good key |
|---|---|
| A comment posted | `comment:4512` |
| An order paid | `order:2026-0193:paid` |
| A game played by one of its players | `game:812:player:44` |
| A daily visit | `visit:member:44:2026-11-07` |

The same key for a **different** gesture — another member, verb, object, quantity or context — raises
`IdempotencyConflict`: it is a bug in how the application builds its keys, or a gesture sent again after its object
was [erased](erasure.md), and recording it would lose one of the two gestures. The moment is left out of the
comparison, since a task run again may stamp it again.

## The moment

**The journal records a gesture dated within its window**: at most thirty days before its clock and five minutes
after it, by default. Outside, `Journal::record()` raises `InvalidActivity` and records nothing. A moment the client
gives, for an action made offline, can then neither reach back to collect the caps of days gone by, nor sit so far
from now that a streak or a period counts its units by the billion.

```php
use DateInterval;
use Tilttek\Activity\Journal;

$journal = new Journal($log, $clock, past: new DateInterval('P7D'), ahead: new DateInterval('PT1M'));
$importer = new Journal($log, $clock, past: null); // a history imported once, with no bound in the past
```

## Cancelling

```php
$journal->cancel('order:2026-0193:paid'); // the order was refunded
```

A cancellation is an entry of its own, at the next position, carrying the cancelled activity: nothing in the journal
is rewritten, and a reader replays it as the reverse of the activity. Cancelling twice returns the first
cancellation; cancelling a key that was never recorded returns null. A cancelled activity cannot be recorded again
under the same key: a new gesture takes a new key.

## Declared verbs

```php
$journal = new Journal($log, $clock, Verbs::of(['news.commented', 'game.*', 'order.paid']));
```

With declared verbs, an activity whose verb no pattern matches raises `UnknownVerb` before anything is written: most
often a typing error that would record a gesture no rule ever reads. Without patterns, every verb is accepted.

## Who may record a verb, and how much

Each verb follows a `VerbRule`: who may record it, and the bounds of its quantity. A gesture outside them raises
`RefusedActivity` before anything is written, as an undeclared verb does.

```php
use Tilttek\Activity\{Source, VerbPattern, VerbRule, Verbs};

$journal = new Journal($log, $clock, new Verbs(
    VerbPattern::fromString('news.*'),
    new VerbRule(VerbPattern::fromString('game.scored'), Source::Client, min: 1, max: 100),
    new VerbRule(VerbPattern::fromString('level.reached'), Source::Client, measure: true, maxStep: 5),
));

$journal->record($activity);                 // the application's code saw the gesture
$journal->record($activity, Source::Client); // a browser game, through a token endpoint
```

| Setting | Default | Rule |
|---|---|---|
| `source` | `Source::Server` | `Server`: the application's code only. `Client`: a client authenticated by a token as well |
| `min`, `max` | 1 and 1 000 000 000 | The quantity of one gesture, bounds included |
| `measure` | false | The quantity is a reading — the highest level reached, the pages read in a book — which only goes up |
| `maxStep` | none | For a measure: how much a reading may rise above the member's highest one, or above zero for the first |

`Verbs::of()` reads the same from plain values: `Verbs::of(['news.*'], ['game.scored' => ['source' => 'client', 'max'
=> 100]])`, with the keys `source`, `min`, `max`, `measure` and `max_step`; `Verbs::toArray()` writes them back, for
an export.

- **Every verb has a rule.** A verb no rule names is recorded by the server only, in any quantity: a client records only
  what a rule entrusts it with. The most specific rule applies: the exact verb, then the longest prefix, then `*`.
- **A rule declares its pattern.** Declaring a single rule makes every other verb undeclared, unless `*` or its pattern
  is declared as well.
- **A reading of a measure** below the member's highest one is refused, and so is one that rises more than `maxStep`.
  A cancelled reading no longer counts. The same gesture recorded again under its key is found, not checked again.
  Two readings recorded at the very same moment are each checked against those already written: the bounds hold
  against a forged client, not between two requests of the application racing each other.

The source is the application's to tell: a client never says it is the server. Record a client's gesture through an
endpoint that authenticates the member by a short token, never by the application's own key, and pass
`Source::Client`.

## Members out of play

The staff, the test accounts and the robots take part in no game. A `Contract\OutOfPlay` says who they are;
`OutOfPlayMembers` names them, with the application's own answers:

```php
use Tilttek\Activity\OutOfPlayMembers;

$outOfPlay = OutOfPlayMembers::of(['member:1', 'member:2'], [$staffByRole]);
$journal = new Journal($log, $clock, outOfPlay: $outOfPlay);
$projector = new Projector($log, $checkpoints, outOfPlay: $outOfPlay);
```

Their gestures are recorded — the journal stays the record of what happened, and a package that keeps its own facts
in it, such as kudos, still finds them —, but **no observer is told of them**, so no projection, reward or webhook
follows, and `Appended::$inPlay` is false. The `Projector` given the same answer hands them to no projection when it
catches up or rebuilds. The answer is read at each recording and each reading: a member taken out of play keeps what
the projections derived until they are rebuilt, and a member put back in play takes part from then on.
`Journal::totals()` reads the journal itself and counts them: a reward reads a projection.

## Observers

A `JournalObserver` is told of each **new** entry, recorded or cancelled, right after it is written, in the same
process; a duplicate is not told, nor an entry of a member out of play. An observer that fails lets its exception
through, after the entry is written. `LiveProjections` is the observer that keeps the projections up to date ([Projections](projections.md)).

The entry is written before the observers are told, so a failure leaves it recorded: the request repeated under the same
key finds it there. An observer that keeps a checkpoint implements `Contract\ResumableObserver`: the journal hands it
the entry it found, recorded or cancelled again, through `resume()`, and the observer takes it up if its checkpoint is
before the entry's position — `LiveProjections` catches up the projections still before it. A checkpoint already exists
for each projection, so no outbox is added: the journal is the outbox, the checkpoints say what was processed, and the
repeated request, the next entry or a scheduled catch-up makes up a failure.
