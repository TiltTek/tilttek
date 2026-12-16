# Exclusions

A member whose gains are irregular — games recorded twice, points bought, a shared account — is kept out of a board,
or of every board, for a time, without erasing their activity:

```php
$leaderboards->exclude($member, 'Games recorded twice', new DateTimeImmutable('2026-11-30'), 'games-month');
$leaderboards->exclude($member, 'Shared account', new DateTimeImmutable('2026-12-31'));          // every board
$leaderboards->exclude($member, 'Points bought', $until, 'weekly-xp', from: $startOfTheWeek);   // from a past moment
```

An `Exclusion` holds the member, the board — none for every board —, its start, included, its end, excluded, the
reason, up to 500 characters, and the moment it was recorded. It is the journal of the decision: the reason is kept,
never shown to the other members, and the member reads it with their export.

## What it changes

Every period of the board that the exclusion overlaps leaves the member out, the others moving up:

- the standings: the member's line is not among the first, the members after them rank one place higher, and the
  count of ranked members omits them; `rank()` returns null for them, even for themselves;
- the titles: the member holds none of the board's, and a leader's title goes to whoever ranks first without them;
- the teams: their score is not added to their team's;
- the snapshots: one taken at the end of the period leaves them out; one taken before the exclusion was recorded is
  read without them, each line after theirs moving up one rank, those sharing their rank keeping it.

A board ranked since ever, or over a sliding window, has no bounded period: it leaves the member out while the
exclusion is in force. The member's activity and scores stay, and count again for the periods the exclusion does not
overlap. The leagues read the exclusions only when `Leagues` is given the `ExclusionStore` as well — `league_exclusions`
in the bundle —: a member excluded for a time that overlaps a week enters no division of it, and one who entered before
is neither moved nor counted when it is settled ([Leagues](leagues.md#exclusions)). Without it, the default, the
application leaves an excluded member out of a league by its own means.

## Lifting it

```php
$leaderboards->lift($member, 'games-month'); // the exclusions of that board only
$leaderboards->lift($member);                // every one
$leaderboards->exclusions($member);          // the journal, lifted or not
```

Lifting annuls an exclusion not lifted yet, past, under way or to come: it leaves the member out of nothing any more,
as if it had never been decided, and stays in the journal with the moment it was lifted. To shorten one instead, lift
it and exclude again until the new end.

The exclusions need an `ExclusionStore` given to `Leaderboards`: without one, `exclude()` is refused with
`InvalidLeaderboard`, and nobody is ever left out.
