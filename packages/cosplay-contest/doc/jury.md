# The jury

The jury scores on phil/proposal-review: one campaign for each division, whose proposals are the registered entries of
the division and whose authors are their contestants. A judge is therefore never asked to score an entry they are part
of, and phil/proposal-review refuses it if they try.

```php
use Phil\ProposalReview\Phase;
use Phil\ProposalReview\PhaseWindow;
use Phil\ProposalReview\Schedule;
use Tilttek\CosplayContest\Jury;

$schedule = new Schedule([
    new PhaseWindow(Phase::Review, $prejudging, $showEnds),
    new PhaseWindow(Phase::Deliberation, $showEnds, $ceremony),
]);

$campaigns->save(Jury::campaign($contest, 'master', $schedule));

foreach (Jury::proposals($registrations, 'master') as $proposal) {
    $proposalStore->save($proposal);
}

$board->review(Jury::campaignId($contest, 'master'), 'e-17', 'judge-2', $scores);
$standings = $board->standings(Jury::campaignId($contest, 'master'));
```

- The campaign of a division is named after the contest and the division, joined by a dot: `spring.master`.
- The pre-judging of craftsmanship, before the show, and the scores of the stage walk both fall in the review phase.
- `Jury::criteria()` is the usual grid: craftsmanship weighs 3, accuracy to the character 2, presentation on stage 1,
  each from 0 to 10. A contest passes its own criteria to `Jury::campaign()` when its rules differ.
- `Jury::policy()` is the usual policy: not blind, since the judges see the contestants on stage; three scores an
  entry, their mean; no judge sees the others' scores; every judge may score every entry. A contest passes its own
  `ReviewPolicy` when it assigns judges or wants the median.
- A refusal of phil/proposal-review, such as no criteria, is thrown as `InvalidCosplayContest`, its message kept.

For a large public vote where no one sees every entry, the pairwise voting of phil/proposal-review runs on the same
campaign: each voter is shown two entries and picks one.
