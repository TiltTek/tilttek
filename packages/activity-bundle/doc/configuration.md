# Configuration

```yaml
tilttek_activity:
    store: doctrine            # or memory, for tests
    connection: default        # the DBAL connection of the journal
    verbs: []                  # the declared verbs, as patterns; empty accepts every verb
    rules: {}                  # who may record a verb, and the bounds of its quantity, by pattern
    out_of_play: []            # the members who earn nothing and appear in no ranking
    webhooks:
        bus: messenger.bus.default
        subscriptions: {}      # the receivers told of the gestures of chosen verbs
    gap_wait: PT10S            # how long the reading waits for a position not yet committed
    batch_size: 500            # entries read at a time by a projection, and by the export of a member
    lock_factory: lock.factory # the locks that keep two runs of a projection apart; ~ for none
    projections: live          # live, messenger or manual
    projection_bus: messenger.bus.default   # the bus of the projections' messages, in messenger mode
    dates:
        past: P30D             # how long before now a gesture may be dated; ~ for no bound
        ahead: PT5M            # how long after now a gesture may be dated
    privacy:
        member_kind: member    # a data subject "44" is the member "member:44"
```

| Key | Default | Meaning |
|---|---|---|
| `store` | `doctrine` | `doctrine` keeps the journal and the checkpoints in the database; `memory` keeps them in the process, for tests |
| `connection` | `default` | The DBAL connection, `doctrine.dbal.<name>_connection`; the schema listener is tied to it |
| `verbs` | `[]` | Patterns such as `game.played`, `game.*` or `*`; a wrong pattern fails when the container is compiled; an undeclared verb raises `UnknownVerb` when it is recorded |
| `rules` | `{}` | By pattern: `source` (`server`, the default, or `client`), `min` and `max` (1 and 1 000 000 000), `measure` (false) and `max_step` (none, for a measure only); a rule declares its pattern as a verb; a wrong rule fails when the container is compiled ([Recording activity](recording.md#rules-and-members-out-of-play)) |
| `out_of_play` | `[]` | Member references such as `member:44`; services that implement `OutOfPlay` answer for the others |
| `webhooks.bus` | `messenger.bus.default` | The Messenger bus the deliveries are sent on |
| `webhooks.subscriptions` | `{}` | By name: `url`, `secret`, `verbs` and `consent` ([Webhooks](webhooks.md)) |
| `gap_wait` | `PT10S` | An ISO 8601 duration: how long the reading of the journal in the database waits for a position missing below a visible entry, from the moment that entry was written ([The journal in the database](database.md#dates-and-positions)) |
| `batch_size` | `500` | At least 1 |
| `lock_factory` | `lock.factory` | The service of the Symfony `LockFactory` whose locks keep two runs of a projection apart; its store is one every server shares ([Projections](projections.md#one-run-at-a-time)); `~` for no lock; unused with `store: memory` |
| `projections` | `live` | `live`: each new entry catches up the projections that read it, in the same request; `messenger`: it sends them a `CatchUpProjection` message ([Projections](projections.md)); `manual`: only `tilttek:activity:catch-up` catches them up |
| `projection_bus` | `messenger.bus.default` | The Messenger bus the messages are sent on and handled from, in `messenger` mode |
| `dates.past` | `P30D` | An ISO 8601 duration: a gesture dated earlier before the clock raises `InvalidActivity`; `~` lifts the bound, for an application that imports a history |
| `dates.ahead` | `PT5M` | An ISO 8601 duration: a gesture dated later after the clock raises `InvalidActivity` |
| `privacy.member_kind` | `member` | The kind of the reference a data subject of `phil/privacy-bundle` stands for |

The services keep no state between requests: they are safe in a worker. The journal and the checkpoints in memory, for
tests, empty themselves when the kernel resets.

## Carrying the configuration to another site

The verbs, their rules and the subscriptions live in the application's configuration files, deployed with its code.
To check that the live site declares what the test site does, export one and import it into the other:

```bash
bin/console tilttek:activity:export-configuration > activity.json      # on the test site
bin/console tilttek:activity:import-configuration activity.json         # on the live site
bin/console tilttek:activity:import-configuration activity.json --check # in a deployment: fails on a difference
```

The file is JSON — `format` `tilttek/activity-configuration`, `version` 1, `verbs`, `rules`, `webhooks` — and holds
no address, no secret and no member: those stay with each site. The import reads it strictly, lists how it differs
from this site's configuration, and gives the YAML that declares the same, each subscription's address and secret read
from environment variables named after it (`TILTTEK_ACTIVITY_WEBHOOK_DISCORD_URL`). Two subscriptions whose names give
the same variables, such as `a-b` and `a_b`, are refused: rename one of them. A subscription that asks for
consent on one side only is named as such. It writes no file: the configuration is code. It needs `symfony/yaml`.
