# Database

The bundle maps its entities by itself: `doctrine:migrations:diff` writes the tables.

| Table | What a row is |
|---|---|
| `tilttek_cosplay_contest_contest` | A contest, its dates, its running order and its awards. |
| `tilttek_cosplay_contest_division` | A division, at its position. |
| `tilttek_cosplay_contest_entry` | An entry; its sequence is the order of the waitlist. |
| `tilttek_cosplay_contest_contestant` | A person of an entry. |
| `tilttek_cosplay_contest_judge` | A judge of a division. |
| `tilttek_cosplay_contest_score` | The scores a judge gave an entry. |
| `tilttek_cosplay_contest_recusal` | An entry a judge leaves to the others. |
| `tilttek_cosplay_contest_vote` | The vote of a badge, under a keyed hash. |

The dates are kept in UTC. On MySQL and MariaDB, the identifiers have a binary collation, since `Alix` and `alix` are
two members.

## Several writers at once

A change of a contest first writes its row, which locks it, then reads the contest and changes it. Two entries sent for
the last place are therefore handled one after the other. The votes take no lock: their primary key refuses a second
vote of a badge.

Your application may call `Registry` inside its own transaction, even after it read something there: on MySQL and
MariaDB, the reads of a change lock their rows, and so ignore the older snapshot. The contest then stays locked until
your transaction ends: keep it short. A deadlock undoes the whole transaction, so it is yours to start again.
