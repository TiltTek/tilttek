# Extension points

| Interface | Tag, by autoconfiguration | What the application does with it |
|---|---|---|
| `Tilttek\Activity\Projection\Projection` | `tilttek_activity.projection` | Keeps derived state from the journal, caught up and rebuilt by the bundle |
| `Tilttek\Activity\JournalObserver` | `tilttek_activity.observer` | Is told of each new entry, in the same process |
| `Tilttek\Activity\Contract\OutOfPlay` | `tilttek_activity.out_of_play` | Says which members take no part in the game, besides `out_of_play` |
| `Infrastructure\Webhook\WebhookConsent` | — | Says whether a member agreed that a subscription receives their gestures: alias `WebhookConsent` to the application's service |
| `Tilttek\Activity\Log\ActivityLog` | — | Replaces the journal's storage: alias `ActivityLog` to the application's service |
| `Tilttek\Activity\Projection\Checkpoints` | — | Replaces the checkpoints' storage: alias `Checkpoints` to the application's service |
| `Tilttek\Activity\Contract\ProjectionLock` | — | Replaces the lock of the projections: alias `ProjectionLock` to the application's service |

The services `Journal`, `Projector`, `Projections`, `ActivityLog`, `Checkpoints` and `OutOfPlay` are public.
