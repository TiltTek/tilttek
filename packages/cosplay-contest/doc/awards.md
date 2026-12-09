# Awards

```php
use Tilttek\CosplayContest\Awards;
use Tilttek\CosplayContest\Jury;

$awards = Awards::decide(
    $registrations,
    [
        'beginner' => $board->standings(Jury::campaignId($contest, 'beginner')),
        'master' => $board->standings(Jury::campaignId($contest, 'master')),
    ],
    $publicVote->count($votes),
    bestInShow: true,
);

foreach ($awards as $award) {
    // $award->kind, $award->division, $award->entries, $award->score
}
```

- Only a registered entry of the division, with a score and enough scores by the campaign's policy, is ranked.
- The best in show is the best score of every division together; it leaves its division's awards to the others.
  `bestInShow: false` gives no best in show, and each division keeps its best.
- Each division, in the contest's order, has a winner, then a runner-up, when it has entries ranked.
- The people's choice is the first place of the public vote; its score is the number of votes.
- Entries with the same score share their award, in the order of the standings.
- The awards come in this order: best in show, each division's winner then runner-up, the people's choice.
- Standings for a division the contest does not have are refused with `UnknownEntry`.

| `AwardKind` | Score |
|---|---|
| `BestInShow` | The jury's, from 0 to 1. |
| `DivisionWinner` | The jury's, from 0 to 1. |
| `DivisionRunnerUp` | The jury's, from 0 to 1. |
| `PeoplesChoice` | The number of votes. |
