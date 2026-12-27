# Configuration

The bundle's configuration lives under `tilttek_looking_for_group`:

```yaml
# config/packages/tilttek_looking_for_group.yaml
tilttek_looking_for_group:
    store: doctrine
    connection: default
    table_prefix: tilttek_lfg_
    safety_tool_policy: required
    message_retention_days: 90
```

| Option | Default | What it does |
|---|---|---|
| `enabled` | `true` | Registers the bundle's services; `false` registers none. |
| `store` | `doctrine` | Where the details of the posts and the messages of the applications live: `doctrine`, three Doctrine DBAL tables; `service`, the application's services of `TableDetailsStore`, `ApplicationMessages` and `RecordLedger`; `memory`, for tests, emptied when the kernel resets. |
| `connection` | `default` | With `doctrine`, the Doctrine DBAL connection of the tables. |
| `table_prefix` | `tilttek_lfg_` | With `doctrine`, the prefix of the tables `<prefix>details`, `<prefix>application_message` and `<prefix>ledger`: a lowercase letter then up to 39 lowercase letters, digits or `_`. |
| `safety_tool_policy` | `recommended` | Whether a table names a safety tool of `tilttek/table-safety`: `optional`, `recommended` — the form suggests one — or `required`, a table without one is refused. |
| `message_retention_days` | `180` | How many days the message of an application is kept at most, counted from its sending, 30 to 3 650; `tilttek:looking-for-group:purge` deletes the older ones. |

## The tables of the "doctrine" store

| Table | Key | Holds |
|---|---|---|
| `<prefix>details` | `listing` | The kind, the systems, languages and safety tools in JSON, the seats, the beginners flag, the time zone and the weekly slots in JSON, the format and the template of each post. |
| `<prefix>application_message` | `response` | The message of each application. |
| `<prefix>ledger` | `kind`, `id` | Who wrote the details of each post and the message of each application, for which listing, and when. |

With `doctrine/orm`, `LookingForGroupSchemaListener` adds them to the schema the migrations compare; otherwise
`LookingForGroupTables::configure()` adds them to a `Schema`. On MySQL and MariaDB the keys are stored in `utf8mb4_bin`,
so that `T-1` and `t-1` stay two posts, and so is the template. The role of the application needs `SELECT`, `INSERT`,
`UPDATE` and `DELETE` on the three tables.

Put them on the connection of the "doctrine" store of `phil/matchmaking-bundle`, whose own default is `service`: a
listing and its details, or a response and its message, are then written in one transaction.

## Upgrading from 0.1

On MySQL and MariaDB, the `template` of the details takes `utf8mb4_bin`, as the keys already do.
`doctrine:migrations:diff` writes the migration, `doctrine:migrations:migrate` runs it, and every row is kept; nothing
is to be repaired, a template being compared by its exact key in PHP. On PostgreSQL and SQLite, there is nothing to run.
