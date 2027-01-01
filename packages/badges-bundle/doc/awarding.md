# Awarding from the activity

The bundle registers `Tilttek\Badges\BadgeProjection` with the tag `tilttek_activity.projection`:
`tilttek/activity-bundle` hands it each entry of the journal, live when its live projections are on, or by its
commands.

```php
$journal->record(Activity::of('comment:981', 'member:44', 'news.commented', $now, 'comment:981'));
// the projection brings it to the badges whose criteria read news.commented, and awards those reached
```

## Events

When the activity earns a badge, the event dispatcher receives `BadgeAwarded`; when a cancellation withdraws a
revocable badge, `BadgeRevoked`. Both carry the `Award` and the `Badge`.

An event is dispatched at least once: when a listener fails, the award keeps its notice due, and the event is
dispatched again when the projection is handed the entry again — the request repeated, or the next catch-up —, before
the member's next activity, or through `BadgeProjection::deliver($member)`. A listener must therefore be idempotent: it
recognises an award by its member and `Award::occurrence()`. A badge lost and earned again keeps its number, and has
another occurrence.

```php
#[AsEventListener]
final readonly class CongratulateMember
{
    public function __invoke(BadgeAwarded $event): void
    {
        // notify $event->award->member of $event->badge
    }
}
```

`BadgeAwarded` is also dispatched for a badge received [by its QR code](scan-codes.md).

## By hand

The team awards any badge with `Badges::award()`, or with [the command](commands.md): whatever its criterion, and
whatever the dates of its code. The reason is kept as the cause of the award, which the member's export shows. Who may do
it is the application's to check:

```php
#[IsGranted('ROLE_ADMIN')]
public function award(ResourceReference $member, string $badge, string $reason): void
{
    $this->badges->award($member, $badge, $reason); // after the form and its CSRF token are checked
}
```

A badge that is not repeatable and is already held is not awarded again. `Badges::revoke()` withdraws an award made by
hand. An award made by hand dispatches nothing: the application that makes it knows.

## Rebuilds

When a badge's criterion changes, rebuild the projection with `tilttek/activity-bundle`'s command over the period that
changed: the contributions and the awards derived from it are forgotten and the journal replayed. Awards earned again
dispatch no event; awards made by hand are kept.

The notices wait for the end of the replay: only the awards that are new are told. A rebuild stopped and taken up by
another process may tell some again.

## Measures

A `measure` criterion reads a value the application keeps — a balance of points — through the service
`Tilttek\Badges\Measures`, which the application defines; without it, a catalog with a measure fails when the
evaluator is built.
