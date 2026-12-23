# Posts and weeks

The values of a post, of its seats and of its week, which `tilttek/looking-for-group-bundle` posts and searches
through `phil/matchmaking-bundle`; without Symfony, an application builds them the same way and gives their criteria to
its own listings.

## The details of a post

`TableDetails` say the game a post is about:

| Detail | Bounds |
|---|---|
| `kind` | `PostKind::Table`, a table with open seats looking for players, or `PostKind::Players`, players looking for a table. |
| `systems` | 1 to 8 keys of the application's `Systems`, each 1 to 64 lowercase letters, digits, `.`, `_` or `-`, starting with a letter or a digit. |
| `languages` | 1 to 8 BCP 47 tags, case-folded, `_` read as `-`: `fr_CA` is kept as `fr-ca`. |
| `seats` | 1 to 20: the open seats of a table, the players of a group. |
| `forBeginners` | A table that welcomes beginners, or players who are. |
| `safetyTools` | The tools of `tilttek/table-safety` the table uses, none by default. |
| `availability` | The slots of the week, or none. |
| `format` | `GameFormat::OneShot` or `GameFormat::Campaign`, or none when either. |
| `template` | The key of the `TableTemplate` the post comes from, or none. |

Each value is kept once, in the order given. `criteria()` turns the values a search filters on into criteria of
`phil/listings`, named `lfg.kind`, `lfg.system`, `lfg.language`, `lfg.seats`, `lfg.beginners`, `lfg.safety`,
`lfg.format` and `lfg.template`; the availability stays with the details, since comparing two weeks across time zones is
no criterion of `phil/listings`.

A regional language is also listed under its base language, and searched so: `fr-ca` gives the choices `fr-ca` and `fr`.
A post in `fr-ca` and a search in `fr` meet, both ways, and so do `fr-ca` and `fr-fr`.

## Seats

A group fits a table when it has no more players than the table has open seats. As criteria, a table lists the range
from one to its open seats and a group the range of its own size, so that the two meet exactly when the group fits: a
group of two looking for a table wants `Seats::of(2)` and finds the tables with two open seats or more; a table with
four open seats looking for players wants `Seats::of(4)` and finds the groups of four players or fewer.

## Weeks and time zones

An `Availability` is a time zone and 1 to 28 `WeeklySlot`s: an ISO day, 1 for Monday to 7 for Sunday, and two times
written `HH:MM`, the end after the start, `24:00` for midnight. A slot ends on the day it starts: Friday 22:00 to 2:00
is two slots, Friday 22:00 to 24:00 and Saturday 00:00 to 02:00.

Two availabilities are compared on the same week in UTC, each slot shifted by the offset its zone has at the moment of
the search, then wrapped around the week: Monday 05:00 in Tokyo is Sunday 20:00 in UTC. A minute covered by two slots
of the same availability counts once.
`Availability::overlapWith()` gives the minutes two availabilities share on the week of the moment given.
