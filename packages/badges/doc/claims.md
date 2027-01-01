# Requests and nominations

Some badges are not earned by an activity the journal sees: *ran my first game*, a painted figure, a costume, a
member who welcomes everyone. A member asks for such a badge, or a peer nominates them, and a person decides. Both go
through one review queue, `Claims`; a vote count never approves anything.

## Declaring them

A badge says how it is claimed, in the catalog:

```php
$catalog = Catalog::fromArray([
    'first-game' => ['requestable' => true, 'criterion' => ['manual' => true]],
    'great-host' => ['nominable' => true, 'criterion' => ['manual' => true]],
]);
```

A badge neither requestable nor nominable is refused by the queue. As for any award by hand, a draft is unknown to it outside
the team, and an archived badge refused.

## The queue

```php
use Tilttek\Badges\Claims;

$claims = new Claims($badges, $claimStore, $clock, openPerNominator: 3, openPerBadge: 20);

$request = $claims->request($member, 'first-game', 'I ran The Hollow Crown last Saturday.', 'media:8812');
$nomination = $claims->nominate($friend, $member, 'great-host', 'She welcomed four new players this month.');

$claims->pending();                        // oldest first, every badge
$claims->pending('great-host', 50, $id);   // one badge, the page after a claim

$award = $claims->approve($request->id, $reviewer, 'Welcome, game master.');
$claims->refuse($nomination->id, $reviewer, 'Not yet: come back after the next season.');
```

When the claim given as `after` no longer exists, the first page comes back.

An approval awards the badge by hand, its cause `claim:<id>`: it is withdrawn like any other award by hand. A refusal
always says why. A claim is decided once; when two reviewers decide at the same time, the store keeps the first and the
second gets an `InvalidBadge`.

The decision and the award are kept together: when the last place went meanwhile, or the process stopped, the claim is
still pending. A store in a database runs `decideWith()` in one transaction, on the connection the awards are written
on:

```sql
UPDATE badge_claim SET status = 'approved', reviewer = :reviewer, decided_at = :at, answer = :answer
WHERE id = :id AND status = 'pending';
```

No row changed: it returns null. One row: it calls the callable, then commits.

The evidence of a request is a reference the application keeps — a file stored and scanned by its media package —, 1
to 255 bytes; the queue never reads it.

## The rules

- A member waits for one decision at a time on a badge, and does not claim a badge they hold unless it is repeatable.
- No one nominates themselves: they request.
- No one decides on a claim they made, nor on one about them. Whether the reviewer may review at all is the
  application's to check.
- Once a nomination of a member for a badge is refused, no one nominates them for it again. A refused request may be
  made again.
- A nominator has at most `openPerNominator` nominations pending (3 by default), a badge at most `openPerBadge` (20).
- When the badge is kept for its first members and they hold it, the approval raises `LimitReached` and the claim stays
  pending.

A refusal of the queue raises `ClaimRefused`, with a message that says which rule.

## Erasure

`Claims::erase()` forgets the claims the member made or received: call it with `Badges::erase()`. A claim
the member reviewed stays with its candidate: the reviewer becomes `erased:member`, and the answer is kept.

`ClaimStore::ofMember()` lists every claim where the member is the candidate, the nominator or the reviewer, for an
export. Read it before the erasure to delete the files their evidence names.

`Store\InMemoryClaimStore` keeps the claims in memory; a database implements `Contract\ClaimStore`, whose contract
`tests/Unit/Store/ClaimStoreTestCase.php` says in tests. In the
transaction that deletes the member's claims, it replaces the reviewer:

```sql
UPDATE badge_claim SET reviewer = 'erased:member' WHERE reviewer = :member;
```
