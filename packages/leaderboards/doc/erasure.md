# Erasure

## The export

`Leaderboards::export($member)` returns what the boards hold about a member:

```php
[
    'appearance' => ['visibility' => 'pseudonym', 'pseudonym' => 'Le Nain Gris'],
    'scores' => [['board' => 'games-month', 'period' => '2026-11', 'value' => 7, 'reached_at' => '2026-11-03T10:00:00+00:00']],
    'placings' => [['board' => 'games-month', 'period' => '2026-10', 'rank' => 2, 'value' => 7, 'reached_at' => '2026-10-02T10:00:00+00:00']],
    'leagues' => [
        'tiers' => ['weekly-xp' => 'silver'],
        'memberships' => [['board' => 'weekly-xp', 'week' => '2026-w45', 'tier' => 'bronze', 'division' => 3, 'joined_at' => '2026-11-03T10:00:00+00:00', 'movement' => 'promoted']],
    ],
    'exclusions' => [['board' => 'games-month', 'from' => '2026-11-07T12:00:00+00:00', 'until' => '2026-11-30T00:00:00+00:00', 'reason' => 'Games recorded twice', 'recorded_at' => '2026-11-07T12:00:00+00:00', 'lifted_at' => null]],
]
```

## The erasure

`Leaderboards::erase($member)` removes the member's contributions and scores, their lines in every snapshot, their
choice of appearance, their tiers and memberships in the leagues, and their exclusions, and returns an `Erasure`
counting them. The other members keep their ranks in the snapshots and their divisions; the current standings move up,
since the member no longer holds a score.

`leagues` is empty when `Leaderboards` is given no `Leagues`.

`ValkeyScoreStore` keeps an index of the scores of each member. Erasing the member empties that index, entries whose
score is no longer held included — a partial write from a restore or a hand edit leaves no trace of the member behind.
Only the scores still held are counted.

The journal of activity is erased by `tilttek/activity`: a rebuild after an erasure finds nothing of the member.

Two things stay with the application. The snapshots and settlements already handed to an observer
(`snapshotTaken`, `leagueSettled`) keep the member's reference wherever the application stored them. And a projection
or a `settlePeriod()` running while the member is erased can write a score, a tier or a membership back: erase once the
member's activity is erased and no settlement is running, or erase again after it.
