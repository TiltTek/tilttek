# Reference

The classes, under `Tilttek\SessionSchedulerBundle`. What is marked `@internal` may change at any version.

| Class | What it is for |
|---|---|
| `Application\ScheduleChanges` | `make()`: a change with the scheduler, whole or not at all, made again on a conflict; `makeOn()`: the same, only while a session is at the version a page showed |
| `Application\ScheduleReader` | `series()`, `run()`, `session()`, `runSession()`, `seriesOf()`, `countSeriesOf()`, `coming()`, `countComing()`, `comingIn()`, `pastIn()`, `calendar()`, `now()`: the schedule as a member may read it |
| `Application\SeriesSession` | A session with its series: `gameMaster()`, `members()`, `takesPart()`, `reply()`, `present()` |
| `Application\Reminders` | `sendDue()`: hands over the reminders due |
| `Application\SessionReminder` | What a member is reminded of |
| `Application\CalendarFeeds` | `issue()`, `revoke()`, `givenAt()`, `memberOf()`: the calendar addresses |
| `Application\MemberForgetter` | `forget()`: takes a member out of the schedule |
| `Application\DispatchedEvents` | The observer of the library, on the event dispatcher |
| `Application\Contract\SessionAccess` | `member()`: who the viewer is |
| `Application\Contract\CampaignDirectory` | `names()`, `runBy()`, `members()`: the campaigns |
| `Application\Contract\MemberDirectory` | `names()`: the members |
| `Application\Contract\ReminderSender` | `send()`: tells a member that a session comes |
| `Application\Contract\ScheduleCatalog` | The series and the sessions of a member, a page at a time |
| `Application\Contract\ReminderLedger` | The reminders handed over |
| `Application\Contract\FeedStore` | The digests of the calendar addresses |
| `Application\Contract\UnitOfWork` | `run()`: a work kept whole or not at all |
| `Domain\Model\SeriesRecord`, `PlayerRecord`, `SessionRecord`, `ReplyRecord`, `ReminderRecord`, `FeedRecord` | The rows, to read in DQL |
| `Infrastructure\Doctrine\DbalSessionStore` | The store of `tilttek/session-scheduler`, and the `ScheduleCatalog` |
| `Infrastructure\Doctrine\DbalReminderLedger`, `DbalFeedStore`, `DbalUnitOfWork` | The other ports, on the same connection |
| `Infrastructure\Privacy\SessionSchedulerPrivacy` | The module `tilttek_session_scheduler` of `phil/privacy-bundle` |

The series, the sessions, the replies and the proposals are the classes of `tilttek/session-scheduler`.

## The command

| Command | What it does |
|---|---|
| `tilttek:session-scheduler:remind` | Hands over the reminders due; it exists when `reminder_sender` is set. |

## The routes

Their names start with `tilttek_session_scheduler_`:

| Route | Methods |
|---|---|
| `index`, `session`, `series`, `series_show`, `new`, `calendar` | GET |
| `create`, `edit`, `plan`, `add`, `dates` | GET, POST |
| `move`, `postpone`, `substitute`, `propose` | GET, POST |
| `confirm`, `absent`, `hold`, `cancel`, `calendar_issue`, `calendar_revoke` | POST |
| `feed` | GET, without a session |
| `css` | GET, public |

## The refusals

| Code in the address | When |
|---|---|
| `stale` | The session changed since the page was read, or under each of five attempts. |
| `refused` | The library does not allow the change. |
| `reply` | The session has started or is cancelled, or the member reached `max_coming`. |
| `held` | The session has not started, or is cancelled. |
| `over` | The session no longer changes. |
| `invalid` | A value is out of its bounds. |
| `unconfirmed` | The box that confirms the change was not ticked. |

## Twig

| Function | What it gives |
|---|---|
| `session_scheduler_kit(component)` | The name of a component of the UX kit in the application. |
| `session_scheduler_moment(date)` | The date and its time, in its own time zone and the language of the page. |
| `session_scheduler_day(date)` | The date alone. |
| `session_scheduler_title(session)` | When a session is, for its title: the day, with the time when its campaign has another session that day, and the offset from UTC when a change of clocks repeats that time. |
| `session_scheduler_zone(date)` | The name of its time zone. |
