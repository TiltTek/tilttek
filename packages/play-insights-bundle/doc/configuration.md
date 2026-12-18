# Configuration

The bundle's configuration lives under `tilttek_play_insights`:

```yaml
# config/packages/tilttek_play_insights.yaml
tilttek_play_insights:
    enabled: true
    store: doctrine
    connection: default
    time_zone: America/Toronto
```

| Option | Default | What it does |
|---|---|---|
| `enabled` | `true` | Registers the bundle's services; `false` registers none. |
| `store` | `doctrine` | Where the counts are kept: `doctrine`, or `memory` for tests, where they last as long as the process. |
| `connection` | `default` | The Doctrine DBAL connection of the counts, and the one whose schema gets their table. |
| `time_zone` | `UTC` | The time zone of the days the counts are kept by; a name of the IANA database, refused otherwise. |

A count belongs to the day of its moment in `time_zone`: a badge unlocked at 03:00 UTC is counted on the day before in
`America/Toronto`. Choose the time zone the reports are read in — the one of `phil/reporting-bundle` — so that a
period's days are the reader's.
