# Tilttek Session Scheduler Bundle

[Français](README.fr.md)

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/session-scheduler-bundle/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/session-scheduler-bundle)

**Campaign sessions in a Symfony application: recurring dates, attendance and absences, substitute game masters,
reminders and a personal iCalendar feed.**

tilttek/session-scheduler-bundle brings `tilttek/session-scheduler` to a Symfony application where tables play campaigns.
The library holds the rules — the series, its dates, the absences, the quorum, the reminders due —; the bundle adds the
tables of the database, the pages, the access, the hand-over of the reminders, a calendar address per member and the
requests about personal data. An application without Symfony uses the library alone.

- **A series, then its sessions.** A game master says how often the table meets, and plans the sessions through a day.
  Planning again adds only what is new.
- **An answer in one press.** A player says that they come or that they are absent. An absence after the notice is recorded
  all the same, marked late for the game masters.
- **Two answers at once.** Both are kept: a change made while the session changes is made again on what is there.
- **A postponement, whole or not at all.** The session and the next ones all move, or none does.
- **A substitute for one session**, who reads that session and nothing else of the series.
- **Reminders that go once.** Handed over every few minutes, checked again just before: no reminder for a member absent
  meanwhile, nor for a session cancelled.
- **A calendar address per member**, which a calendar application reads without signing in, and which the member removes.
- **Works without JavaScript**, in English and in French.

## Status

| Part | Status |
|---|---|
| The series, the sessions and the replies, on Doctrine | Implemented and tested |
| The pages of a player and of a game master | Implemented and tested |
| The reminders, by a command or Symfony Scheduler | Implemented and tested |
| The calendar address and its iCalendar file | Implemented and tested |
| The export and the erasure through `phil/privacy-bundle` | Implemented and tested |

The bundle sends no mail and publishes nothing on Discord: the application does, from the reminders and the events. A
session cancelled does not come back.

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | The requirements, the installation, the routes, the firewall and the schedule. |
| [Configuration](doc/configuration.md) | Every option, with its default value. |
| [Screens](doc/screens.md) | Each page, who opens it and what it refuses. |
| [Reminders](doc/reminders.md) | When a reminder goes, and to whom. |
| [Calendar](doc/calendar.md) | The secret address of a member and the file it gives. |
| [Booking a game master](doc/gm-booking.md) | Paid sessions, with `phil/reservation-bundle`. |
| [Database](doc/database.md) | The six tables, the migrations and the writers at once. |
| [Privacy](doc/privacy.md) | What is kept of a member, who reads it, its export and its erasure. |
| [Extension points](doc/extension-points.md) | The ports, the services, the events and the templates. |
| [Testing](doc/testing.md) | How an application tests its own services with the bundle. |
| [Reference](doc/reference.md) | The classes, the routes and the Twig functions. |

## Quick start

```php
// config/bundles.php
Tilttek\SessionSchedulerBundle\TilttekSessionSchedulerBundle::class => ['all' => true],
```

```yaml
# config/packages/tilttek_session_scheduler.yaml
tilttek_session_scheduler:
    session_access: App\Session\Access
    campaign_directory: App\Session\Campaigns
    member_directory: App\Session\Members
```

```yaml
# config/routes/tilttek_session_scheduler.yaml
tilttek_session_scheduler:
    resource: '@TilttekSessionSchedulerBundle/config/routes.php'
    prefix: /sessions
```

Every page is refused until `session_access` names a service: the [extension points](doc/extension-points.md) show one.

## Requirements

PHP 8.5 or later, Symfony 8.2 or later, and Doctrine's ORM 3.8 or later.

## Contributing

Contributions are welcome on the Tilttek monorepo: read the [contributing guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability in private, as the [security policy](SECURITY.md) explains,
never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
