# Projections

A projection is a reader of the journal that keeps its own state — the points of a member, the progress of a badge,
the games played this season — so that the journal is read in full only when a rule changes.

## Writing one

```php
use Tilttek\Activity\Entry;
use Tilttek\Activity\Filter;
use Tilttek\Activity\Projection\Projection;

final class GamesPlayed implements Projection
{
    public function name(): string { return 'games_played'; }

    public function filter(): Filter { return Filter::all()->verbs('game.played'); }

    public function apply(Entry $entry): void
    {
        $this->store->add($entry->activity->member, $entry->isCancellation() ? -1 : 1, $entry->position);
    }

    public function reset(?DateTimeImmutable $since): void
    {
        $this->store->forgetFrom($since); // everything when $since is null
    }
}
```

- **`name()`** is the name its checkpoint is kept under: 1 to 64 lower-case letters, digits, `_`, `.` or `-`,
  starting with a letter. Two projections cannot share a name.
- **`filter()`** says which activities it reads; the others are not handed to it.
- **`apply()`** receives a recorded activity, or the cancellation of one, to undo. A crash between applying and saving
  the checkpoint hands the same entries again: keep the positions applied, or make `apply()` tolerate a repeat.
- **`reset()`** forgets what was derived from the activities from `since` on, before they are handed again.

## The projector

```php
use Tilttek\Activity\Projection\Projector;

$projector = new Projector($log, $checkpoints, batchSize: 500);
$projector->catchUp($gamesPlayed);              // the entries it has not seen
$projector->rebuild($gamesPlayed, $seasonStart); // a rule changed: replay the season
$projector->lag($gamesPlayed);                   // how many positions the journal goes past its checkpoint
```

- **Catching up** hands the projection the entries after its checkpoint, in batches; the checkpoint moves after each
  batch, so a failure loses at most one batch, which the next run hands again. Entries the filter leaves out move the
  checkpoint too, to the end of the journal as it was when the run began.
- **Members out of play**: a projector given `outOfPlay` hands none of their entries to a projection, when it catches
  up or rebuilds; the checkpoint moves past them ([Recording activity](recording.md#members-out-of-play)).
- **Rebuilding** resets the projection from `since` on — entirely without it — and hands it the activities of that
  period again, from the start of the journal. When the projection's own filter starts later, the later start wins.
  The entries the projection had not seen yet are handed to it whatever their date. A projection that has seen nothing
  reads the whole journal: to begin at a date, its `filter()` says so.
- **A rebuild stopped halfway** — a crash, a deployment — is finished by the next catch-up, over the same period: from
  the last batch, or from the reset when it did not end. Until then `lag()` counts what is left. A projection that keeps
  in memory what its reset forgot, to announce nothing twice, has lost it by then, and may announce again.
- **The lag** counts positions: at most that many entries are left to read, those erased or left out by the filter
  included. A lag of 0 does not say that everything was read: a journal that waits for a missing position, as the one of
  `tilttek/activity-bundle` does, does not count the entries above it meanwhile.
- **The end of a rebuild**: a projection that implements `ReplayedProjection` has its `replayed()` called once the
  activities of the rebuild have all been handed again, before those written since it began. One that announces what it
  derives waits until then, and announces only what changed. An ordinary catch-up never calls it.
- **One run at a time.** Two runs of the same projection at the same moment would apply the same entries twice: give the
  projector a `ProjectionLock`, or run catch-ups from one worker. A catch-up that finds another run under way applies
  nothing and returns 0: that run takes up what is left before it ends. A rebuild waits for its turn. The lock does not
  cover a transaction the application holds open around the gesture, which commits after the lock is released:
  `apply()` tolerates a repeat all the same.

`Checkpoints` keeps the position of each projection by its name; `InMemoryCheckpoints` is the one in memory. The projector
keeps the rebuild under way there too, under two names of its own for each projection rebuilt: `#since:` and `#end:`,
then 32 hexadecimal digits.

## Live projections

```php
$journal = new Journal($log, $clock, observers: [new LiveProjections($projector, new Projections([$gamesPlayed]))]);
```

`LiveProjections` catches up, after each new entry, every projection whose filter reads it. If a projection fails, the
entry stays recorded and the projection's checkpoint stays before it: the next catch-up hands it again, and the same
request repeated under the same key catches up, through `resume()`, the projections whose checkpoint
(`Projector::behind()`) is still before the entry. A failing projection does not hold back the others: each is tried, then
the first failure comes through. An application
with many projections, or slow ones, keeps them out of the request and catches them up from a scheduled task instead.
