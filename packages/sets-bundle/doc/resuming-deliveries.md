# Resuming deliveries

A completion whose event handler threw stays undelivered until it is told again. The command, the message and the
schedule call `Sets::deliverPending()`, which tells the completions of the holders waiting the longest; a holder whose
delivery failed is passed by until the delay of the backoff is over, and repeated failures are told by a
`Tilttek\Sets\Event\DeliveryKeepsFailing` event.

## The command

```sh
bin/console tilttek:sets:deliver                      # the 100 holders waiting the longest
bin/console tilttek:sets:deliver --limit=1000         # up to 1 000 holders, at most 10 000
bin/console tilttek:sets:deliver --holder=member:1042 # every undelivered completion of one holder
```

It prints how many completions were delivered. When a handler throws, the other holders are told all the same and
the command exits with a failure that says how many completions were delivered and which exception was thrown first,
so that a cron job or a monitor sees it. It names the class of that exception only: its message may hold personal data.
Add `-v` to read it. `--limit` does not apply with `--holder`, which tells the holder at once, postponed or not.

## The schedule

The `tilttek_sets` schedule sends a `DeliverPendingCompletions` message every five minutes, for the 100 holders
waiting the longest. A worker consumes the schedule through its transport, `scheduler_tilttek_sets`:

```sh
bin/console messenger:consume scheduler_tilttek_sets
```

A run whose handler threw ends with `DeliveryFailed`, which the worker logs; the next run tells the rest again.

### The state of the schedule

The bundle prepends `stateful: true` and `process_only_last_missed_run: true` to `scheduler.schedules.tilttek_sets`.
The schedule keeps its last run in the pool `cache.scheduler`, built on `cache.app`, so that a worker that restarts
resumes where the last one stopped, and, when the service `lock.factory` exists, it runs under the lock
`scheduler_tilttek_sets`, in one worker at a time. After a stop, the runs missed meanwhile make one: a run tells the
holders waiting the longest whenever it comes, and the runs missed would only have told the same holders again.

The application's own options pass over these ones, for instance:

```yaml
# config/packages/scheduler.yaml
scheduler:
    schedules:
        tilttek_sets:
            cache_pool: cache.shared        # a pool every host reads
            lock_factory: app.lock_factory  # a lock store every host shares
```

`stateful: false`, without a `lock_factory`, drops both the state and the lock. `cache.app` keeps its items on the file
system by default, and `lock.factory` takes the store the application gives the Lock component, such as `LOCK_DSN` in
Symfony's recipe: when the workers of the schedule run on several hosts, give them a pool and a lock store they share,
such as Redis or a database, or each host keeps a state and a lock of its own. A lock only keeps two workers from
sending the same run: a message Messenger delivers again after a failure still reaches the handler a second time. A
completion store that implements `Tilttek\Sets\Contract\DeliveryClaims` keeps such a run, or a `record()` at the same
moment, from telling a completion its worker is telling; without it, the idempotent handlers of the events absorb the
second event.

## Routing the message

The message is handled by the worker that consumes the schedule. To handle it elsewhere, route it to another
transport:

```yaml
# config/packages/messenger.yaml
framework:
    messenger:
        routing:
            Tilttek\SetsBundle\Infrastructure\Messenger\DeliverPendingCompletions: async
```

Without the Scheduler, a cron job that runs the command does the same.
