# Scheduling

Three tasks wait on the clock: the snapshot of each board at the end of its period, the settlement of each week of a
league, and the gestures that leave each sliding window. Each is idempotent — done once, whoever asks first — and finds
what is due on its own, each board in its timezone, so they run at a steady frequency rather than at a board's
midnight.

Two runs at the same moment — two workers without a shared lock, a command beside the schedule — tell each snapshot and
each settlement once too: the snapshot and the week are written by an insert that leaves a row already there alone, and
only the run whose insert lands dispatches `SnapshotTaken`, `LeagueSettled` or `TopReached`. A run that lost the race
still counts the snapshot it tried in what `TakeDueHandler` returns.

## Symfony Scheduler

```yaml
tilttek_leaderboards:
    schedule:
        enabled: true
        frequency: '1 hour'
```

With the schedule enabled, the bundle registers the schedule `tilttek_leaderboards`, which sends a `TakeDue` message at
that frequency, and `TakeDueHandler`, which takes the snapshots due, settles the weeks due and slides the windows. A
worker consumes it:

```sh
bin/console messenger:consume scheduler_tilttek_leaderboards
```

`TakeDue` carries nothing: what is due is read from the stores when it is handled. Enabling the schedule without
`symfony/scheduler` fails when the container is compiled.

### The state of the schedule

The bundle prepends `stateful: true` and `process_only_last_missed_run: true` to
`scheduler.schedules.tilttek_leaderboards`. The schedule keeps its last run in the pool `cache.scheduler`, built on
`cache.app`, so that a worker that restarts resumes where the last one stopped, and, when the service `lock.factory`
exists, it runs under the lock `scheduler_tilttek_leaderboards`, in one worker at a time. After a stop, the runs missed
meanwhile make one: a run finds on its own every snapshot, settlement and window due, whatever the hour, so the runs
missed would have found nothing more to take.

The application's own options pass over these ones, for instance:

```yaml
# config/packages/scheduler.yaml
scheduler:
    schedules:
        tilttek_leaderboards:
            cache_pool: cache.shared        # a pool every host reads
            lock_factory: app.lock_factory  # a lock store every host shares
```

`stateful: false`, without a `lock_factory`, drops both the state and the lock. `cache.app` keeps its items on the file
system by default, and `lock.factory` takes the store the application gives the Lock component, such as `LOCK_DSN` in
Symfony's recipe: when the workers of the schedule run on several hosts, give them a pool and a lock store they share,
such as Redis or a database, or each host keeps a state and a lock of its own. A lock only keeps two workers from
sending the same run: a message Messenger delivers again after a failure still reaches the handler a second time.

## A cron

Without Symfony Scheduler, the commands do the same:

```sh
5 * * * * bin/console tilttek:leaderboards:snapshot && bin/console tilttek:leaderboards:settle && bin/console tilttek:leaderboards:slide
```

## When the scheduler is late

A member who enters a division of a new week settles the weeks still open before it first, in the request: their tier
is right even when no worker ran. The snapshots wait for the next run.
