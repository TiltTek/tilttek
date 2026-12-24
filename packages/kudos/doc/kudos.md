# Giving and reading thanks

## Giving

```php
$given = $kudos->give($giver, $receiver, 'well_played', ResourceReference::of('game', '812'));
$given->new;            // false when the same thanks were already given under the same key
$given->thanks->key;    // the idempotency key
```

`give()` takes the giver and the receiver as `ResourceReference`, a message — its name or a `Message` — and an
optional object, the thing the thanks are for. The message is looked up in the application's list of messages: a name
outside it throws `UnknownMessage`. No text of the member is kept.

The thanks are recorded as an activity of the verb `kudos.given`, dated by the clock:

| Activity | Holds |
|---|---|
| member | the giver |
| object | the receiver |
| context `message` | the message's name |
| context `object` | the reference of the object, at most 100 bytes, or nothing |

An object whose reference is longer than 100 bytes throws `InvalidKudos`.

## Keys

The thanks are recorded once per idempotency key. Given again under the same key, `give()` returns the thanks already
given, with `new` false: it refuses nothing, even when a cap has been reached since, and tells the observers nothing
once each of them took the event.
The same key given to other thanks throws the `IdempotencyConflict` of `tilttek/activity`.

The application may pass its own key — the identifier of the request, say. Without one, the key is
`kudos:` followed by a SHA-256 of the giver, the receiver, the message, the object and the giver's day: the same
thanks clicked twice in a day are given once, and given again the next day.

## Refusals

Thanks are refused with `KudosRefused`, whose `refusal` says why, checked in this order:

| `Refusal` | When |
|---|---|
| `Self` | The giver and the receiver are the same member. |
| `Declined` | The receiver's preferences decline thanks from this giver. |
| `DailyCap` | The giver has given `Limits::$daily` thanks today — five by default. |
| `PairLimit` | The giver has thanked this receiver `Limits::$perReceiver` times in `Limits::$period` — three in seven days by default. |

`refusal($giver, $receiver)` gives the reason without giving anything, or null, and `remainingToday($giver)` the thanks
the giver may still give today: a screen reads them to offer the button or say why not.

The day starts at midnight in the giver's time zone, given by `Contract\MemberTimeZones`, read from the clock. The
period of the limit per receiver ends now and starts `period` earlier, included. Withdrawn thanks still count towards
both, so that giving and withdrawing cannot be repeated without end.

## Requests at the same instant

The caps are checked and the thanks written under a lock of the giver, `Contract\GiverLock`: two requests of the same
giver at the same instant run one after the other, and the second is refused when the first reached a cap. Thanks of
other givers are never held back.

The journal of `tilttek/activity` offers no conditional write, so the lock is the guarantee, and it holds only between
the processes that share it:

| Lock | Holds between |
|---|---|
| `Lock\InMemoryGiverLock`, the default | The requests of one process, such as a long-running worker |
| `Lock\SymfonyGiverLock` | Every process whose `symfony/lock` factory shares its store — Redis, the database, or a directory on one host |

An application served by several processes passes `SymfonyGiverLock` as the last argument of `Kudos`:

```php
use Symfony\Component\Lock\LockFactory;
use Tilttek\Kudos\Lock\SymfonyGiverLock;

$kudos = new Kudos($journal, $clock, $notices, lock: new SymfonyGiverLock(new LockFactory($store)));
```

The lock of a giver is named `tilttek_kudos.giver.` and a SHA-256 hash of their reference, so the store names no member;
it lives at most 30 seconds when the process that holds it dies. The observers are told after the lock is released.

## Reading

| Method | Gives |
|---|---|
| `received($member, $after, $limit)` | The thanks the member received |
| `given($member, $after, $limit)` | The thanks the member gave |
| `givenCount($member, $since, $until)` | How many thanks the member gave in the period |

`received()` and `given()` return a `ThanksPage`: up to `$limit` entries of the journal read after the position
`$after` — 50 by default, 1 to 100 —, oldest first, withdrawn thanks left out, and the position to read the next page
after, null when the journal holds no more. A page may hold fewer thanks than its limit, since withdrawn thanks and
their cancellations take their places in the read.

What a member received is theirs to read: the application calls `received()` with the signed-in member only. The
library offers no total of thanks received, no ranking, and no other reading of what a member received. Thanks show
no count on a profile, and a receiver who wants to share them does so through the application.

`givenCount()` counts the thanks given, withdrawn ones left out, from `$since`, included, to `$until`, excluded: the
measure of a badge for generous members ([Extension points](extension-points.md#the-badge-criterion)).

## Withdrawing and cancelling

`withdraw($giver, $key)` withdraws thanks the giver gave; `cancel($key)` removes thanks whoever gave them, for a
moderator. Each returns false when the key records no thanks — or, for `withdraw()`, thanks of another giver — and
true once the thanks are cancelled, the first time and every time after.

A cancellation is an entry of its own in the journal, as `tilttek/activity` writes it: the thanks are never rewritten.
The observers are told of the first cancellation only.

## Erasing a member

A member is erased through the journal, with `Journal::erase()` of `tilttek/activity`: the thanks they gave are
deleted, and the thanks they received are kept for their givers with the receiver forgotten — `Thanks::$receiver` is
null. An object thanked for that is itself a member's reference stays in the context; the application erases what it
derived from the thanks, such as the notifications it sent.

## Events

`Contract\KudosObserver` is told of `KudosGiven` at least once and of `KudosCancelled` once, after the journal wrote the
entry. Each
event carries identifiers only — the key, the giver, the receiver, the message's name, the object —, for the
application to relay as a notification or a message on its bus. The library sends no notification itself.

An observer that fails does not lose the thanks. `Contract\KudosNotices` keeps the key of the thanks, from before they
are written until every observer took the event: `give()` tries them all, then throws the first exception, the thanks
given. The same thanks given again under their key tell the event again; `deliver($key)` does it without giving
anything, from a scheduled task for instance, and returns whether the observers were told. Thanks withdrawn meanwhile,
or whose giver or receiver was erased, are told to nobody.

Every observer is told again, those that had succeeded included, and two requests of the same thanks at the same
instant may both tell them: an observer handles each `KudosGiven::$key` once.
