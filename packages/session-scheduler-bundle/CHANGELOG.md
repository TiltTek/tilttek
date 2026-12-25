# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/session-scheduler-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.0-alpha.

### Added

- `TilttekSessionSchedulerBundle` and its configuration `tilttek_session_scheduler`: the entity manager, the services of
  the application, the cap of sessions to come, the reminders, the layout and the component kit.
- `DbalSessionStore`, the store of `tilttek/session-scheduler` on Doctrine: the series, their players, their sessions and
  the replies, each kept at its version.
- `ScheduleChanges`: a change made whole or not at all, made again when somebody else changed the session, whose events
  go once it is kept.
- The pages of a player: their sessions to come, their series, and their answer.
- The pages of a game master: a series, its sessions planned from its rule, added, moved, postponed, given to a
  substitute, cancelled or marked held, and dates put to the members.
- The reminders, handed over once per member and per start by `tilttek:session-scheduler:remind`, which Symfony Scheduler
  runs every five minutes.
- A secret calendar address per member, whose iCalendar file holds their sessions.
- The ports `SessionAccess`, `CampaignDirectory`, `MemberDirectory`, `ReminderSender`, `ScheduleCatalog`, `ReminderLedger`,
  `FeedStore` and `UnitOfWork`.
- The events of `tilttek/session-scheduler`, dispatched by the event dispatcher of the application; a listener that
  fails is logged and does not stop the next ones.
- The export and the erasure of a member through `phil/privacy-bundle`, and `MemberForgetter` without it.
- The texts of the pages in English and in French.
