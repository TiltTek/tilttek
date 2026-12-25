# Configuration

Every option, with its default value:

```yaml
# config/packages/tilttek_session_scheduler.yaml
tilttek_session_scheduler:
    entity_manager: default
    session_access: null
    campaign_directory: null
    member_directory: null
    date_proposer: null
    reminder_sender: null
    reminder_frequency: 5 minutes
    max_coming: null
    layout: base.html.twig
    kit_subdirectory: null
```

| Option | What it says |
|---|---|
| `entity_manager` | The entity manager whose connection holds the tables; the bundle maps its entities on it. |
| `session_access` | The service implementing `SessionAccess`; when null, every page is refused but the calendar feed. |
| `campaign_directory` | The service implementing `CampaignDirectory`; when null, no page creates a series. |
| `member_directory` | The service implementing `MemberDirectory`; when null, no member is named. |
| `date_proposer` | The service implementing `DateProposer` of `tilttek/session-scheduler`; when null, no page proposes dates. |
| `reminder_sender` | The service implementing `ReminderSender`; when null, no reminder goes, and the command does not exist. |
| `reminder_frequency` | How often the schedule `tilttek_session_scheduler` hands over the reminders; null when a cron runs the command. |
| `max_coming` | The most sessions to come a member may say they are coming to, 1 to 100; null for no cap. |
| `layout` | The template the pages extend; they fill its blocks `title` and `body`. |
| `kit_subdirectory` | Where the recipes of the kit are, under the components directory; that of `ux_toolkit` when null. |

## The time zone

Each series has its own. The dates are typed and read in it, whatever the time zone of the server, and its sessions start
at the same time of day when the clocks change. The database holds them in UTC, to the second, beside the time zone.
