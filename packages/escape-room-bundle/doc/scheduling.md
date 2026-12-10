# Scheduling

A game whose countdown reached zero ends when `GameDesk::expire()` is called: by the next move refused, or by the
schedule.

## Symfony Scheduler

```yaml
tilttek_escape_room:
    schedule:
        enabled: true
        frequency: 15 seconds   # how often the games due are looked for
        batch: 100              # how many one run ends at most
```

The schedule `tilttek_escape_room` sends an `ExpireDue` message at the frequency given; `ExpireDueHandler` ends the
games due, the earliest first. The message carries nothing: the games are read from the store when it is handled. Run
its worker:

```sh
php bin/console messenger:consume scheduler_tilttek_escape_room
```

A game ended already, or whose time is no longer up, is left as it is: a message handled twice, or by two workers one
after the other, ends each game once. Two runs at the same moment — two workers without a shared lock, the command
beside the schedule — end it once too: each first claims the game's deadline by a conditional write, and only the one
whose claim lands ends it, dispatches `GameFinished` and tells the screens. The game ends at the moment its countdown
reached zero, not at the moment the schedule found it, so the final time is the same whatever the frequency.

### The state of the schedule

The bundle prepends `stateful: true` and `process_only_last_missed_run: true` to
`scheduler.schedules.tilttek_escape_room`. The schedule keeps its last run in the pool `cache.scheduler`, built on
`cache.app`, so that a worker that restarts resumes where the last one stopped, and, when the service `lock.factory`
exists, it runs under the lock `scheduler_tilttek_escape_room`, in one worker at a time. After a stop, the runs missed
meanwhile make one: a run ends every game due when it comes, the earliest first, so the runs missed would have found
nothing more to end, and at the fifteen seconds of the default a stop of an hour would otherwise send hundreds of
messages at once.

The application's own options pass over these ones, for instance:

```yaml
# config/packages/scheduler.yaml
scheduler:
    schedules:
        tilttek_escape_room:
            cache_pool: cache.shared        # a pool every host reads
            lock_factory: app.lock_factory  # a lock store every host shares
```

`stateful: false`, without a `lock_factory`, drops both the state and the lock. `cache.app` keeps its items on the file
system by default, and `lock.factory` takes the store the application gives the Lock component, such as `LOCK_DSN` in
Symfony's recipe: when the workers of the schedule run on several hosts, give them a pool and a lock store they share,
such as Redis or a database, or each host keeps a state and a lock of its own. A lock only keeps two workers from
sending the same run: a message Messenger delivers again after a failure still reaches the handler a second time.

## The command

```sh
php bin/console tilttek:escape-room:expire --limit=100
```

ends the games due, as the schedule does, from cron or by hand.
