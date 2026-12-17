# Statistics

## Reading the campaign

The statistics keep nothing. Each time they are asked, `CampaignStatistics` reads the campaign from its
`Contract\CampaignSource`, which yields three kinds of items over a period, or over the campaign's whole life when the
period is null:

- **sessions** — `Session::held()` with its date, its length in minutes when it was recorded (1 to 1 440, null when
  unknown) and the players present (100 at most, each once); or `Session::cancelled()`, with its date alone;
- **milestones** — a `Milestone` of a `MilestoneKind`: `Level` for a level a character reached, `Story` for a step of
  the story, `Highlight` for a memorable moment the game master noted; with a label of one line, its date and, when
  known, its session;
- **rolls** — a `Roll`: the player, the faces of the die (2 to 1 000) and its natural result.

The source filters by the period, both ends included (`Period::between()`), and yields in any order. Identifiers —
campaigns, sessions, players — are those of the application, 1 to 128 printable ASCII characters without spaces: a
UUID, a ULID, a number or a slug.

## The summary

`summary($campaign, $period)` returns a `CampaignSummary`:

| Field or method | What it holds |
|---|---|
| `held`, `cancelled` | The sessions held and cancelled. A session the source yields twice — the scheduler and the play log may both know it — counts once, as first yielded. |
| `minutes`, `withoutLength` | The minutes of the sessions held whose length is known, and how many held sessions have none. |
| `averageMinutes()` | The average length of the timed sessions, in whole minutes; null when none is timed. |
| `firstSession`, `lastSession` | The dates of the first and the last session held. |
| `attendance` | An `Attendance` for each player who came: `attended` out of `held`, and `rate()` from 0 to 1. The most sessions first, then by identifier in byte order. |
| `attendanceOf($player)` | One player's attendance, or null when they never came. |
| `milestones`, `milestonesOf($kind)` | The milestones in the order they were reached; on the same date, in the order the source yielded them. |
| `dice` | The rolls of the whole table over the campaign's whole life, as a `DiceSummary`, each kind of die shown only when enough players share it; null over a period. |
| `truncated` | Whether a source held more than the statistics read: the figures then cover only part of the period. |

## Bounds

At most `CampaignStatistics::MAX_READ`, 10 000, items are read from each source for one result; the constructor takes a
lower bound. The summary's `truncated` says when a source had more. Ask for a shorter period to cover the rest.

## The dice

`DiceSummary` adds the rolls up by kind of die, the fewest faces first. Each `DieTally` holds the rolls, their total,
how many came up at the highest face and at 1, `average()` and `expectedAverage()`, what a fair die averages.

The summary adds up the dice of the whole table, never one player's, and keeps any one player's luck from being worked
out of it:

- the table's dice come over the campaign's whole life alone: over a period, `dice` is null and the rolls are not read,
  since two periods that overlap but for one roll would tell that roll apart;
- `DiceSummary::ofTable()` leaves out a kind of die fewer than `DiceSummary::TABLE_MIN_PLAYERS`, three, players rolled,
  or one player rolled more than half of: a player who took their own rolls away would read another's alone.

The figures still change as the table rolls: someone who reads the summary before and after a roll they watched learns
nothing the table did not see. `luckOf($campaign, $viewer, $player)` gives a
player their own dice and throws `PrivateLuck` when the viewer is someone else: a player's luck makes a figure the table
mocks, so it stays with that player.

## What the statistics leave out

No figure ranks the characters' deaths, and no figure compares the players' luck. An application that counts deaths
in its own story keeps them as `Story` milestones, with the label the table chose.
