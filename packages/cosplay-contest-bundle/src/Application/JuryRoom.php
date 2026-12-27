<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Application;

use DateInterval;
use DateTimeImmutable;
use Phil\ProposalReview\Campaign;
use Phil\ProposalReview\Exception\ProposalReviewException;
use Phil\ProposalReview\Memory\InMemoryCampaignStore;
use Phil\ProposalReview\Memory\InMemoryProposalStore;
use Phil\ProposalReview\Memory\InMemoryReviewStore;
use Phil\ProposalReview\Phase;
use Phil\ProposalReview\PhaseWindow;
use Phil\ProposalReview\Review;
use Phil\ProposalReview\ReviewBoard;
use Phil\ProposalReview\Schedule;
use Phil\ProposalReview\Score;
use Phil\ProposalReview\Standing;
use Psr\Clock\ClockInterface;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\Exception\UnknownEntry;
use Tilttek\CosplayContest\Jury;
use Tilttek\CosplayContest\Status;
use Tilttek\CosplayContestBundle\Application\Contract\ShowStore;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestNotFound;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestRefused;

/**
 * The jury of a contest, on phil/proposal-review: judges named by division, who score its entries during the judging,
 * never their own, and never see each other's scores.
 *
 * The board of phil/proposal-review is made for each call from the contest just read, so that its campaigns and its
 * proposals never differ from the registrations.
 */
final readonly class JuryRoom
{
    /** The days phil/proposal-review keeps the campaign in deliberation once the judging is over; nothing here depends on it. */
    private const string DELIBERATION = 'P1D';

    public function __construct(
        private ShowStore $shows,
        private ClockInterface $clock,
    ) {
    }

    /**
     * Names a judge of a division, or takes them out with the scores they gave in it.
     *
     * @throws UnknownEntry|ContestNotFound
     */
    public function seat(string $contest, string $division, string $judge, bool $seated): void
    {
        $this->shows->change($contest, static function (Show $show) use ($division, $judge, $seated): Show {
            $show->contest->division($division);
            $others = array_values(array_filter($show->judges[$division] ?? [], static fn (string $other): bool => $other !== $judge));
            $judges = $show->judges;
            $judges[$division] = $seated ? [...$others, $judge] : $others;

            if ($seated) {
                return $show->withJury($judges, $show->scores, $show->recusals);
            }

            $scores = $show->scores;
            $recusals = $show->recusals;

            foreach ($show->registrations->all() as $entry) {
                if ($entry->division === $division) {
                    unset($scores[$entry->id][$judge]);
                    $recusals[$entry->id] = array_values(array_filter($recusals[$entry->id] ?? [], static fn (string $other): bool => $other !== $judge));
                }
            }

            return $show->withJury($judges, $scores, $recusals);
        });
    }

    /**
     * Keeps the scores of a judge for an entry, in place of those they gave before.
     *
     * @param array<string, int> $scores by criterion
     *
     * @throws ContestRefused               when nobody scores now
     * @throws ProposalReviewException      when a score is out of the grid
     * @throws UnknownEntry|ContestNotFound also when the judge may not score this entry
     */
    public function score(string $contest, string $entry, string $judge, array $scores): void
    {
        $this->shows->change($contest, function (Show $show) use ($entry, $judge, $scores): Show {
            $division = self::judged($show, $entry, $judge)->division;

            if (!$show->timetable->isJudging($this->clock->now())) {
                throw ContestRefused::noJudging();
            }

            $board = $this->board($show, $division);
            $review = $board->review(Jury::campaignId($show->contest, $division), $entry, $judge, $this->given($scores));
            $sheets = $show->scores;
            $sheets[$entry][$judge] = new ScoreSheet($scores, $review->submittedAt);

            return $show->withJury($show->judges, $sheets, $show->recusals);
        });
    }

    /**
     * A judge who knows a contestant leaves the entry to the others.
     *
     * @throws ContestRefused               when they already scored it
     * @throws UnknownEntry|ContestNotFound
     */
    public function recuse(string $contest, string $entry, string $judge): void
    {
        $this->shows->change($contest, static function (Show $show) use ($entry, $judge): Show {
            self::judged($show, $entry, $judge);

            if (isset($show->scores[$entry][$judge])) {
                throw ContestRefused::judged();
            }

            $recusals = $show->recusals;
            $recusals[$entry] = [...$recusals[$entry] ?? [], $judge];

            return $show->withJury($show->judges, $show->scores, $recusals);
        });
    }

    /**
     * Whether a judge of the division may score an entry: not theirs, and not one they left to the others.
     */
    public static function mayScore(Show $show, Entry $entry, string $judge): bool
    {
        return $show->isJudge($entry->division, $judge) && !$show->isOf($entry, $judge) && !\in_array($judge, $show->recusals[$entry->id] ?? [], true);
    }

    /**
     * The standings of each division, by division; none without a judging window.
     *
     * @return array<array-key, list<Standing>>
     */
    public function standings(Show $show): array
    {
        if (!$show->timetable->judgingOpens instanceof DateTimeImmutable) {
            return [];
        }

        $standings = [];

        foreach ($show->contest->divisions as $division) {
            $standings[$division->id] = $this->board($show, $division->id)->standings(Jury::campaignId($show->contest, $division->id));
        }

        return $standings;
    }

    /**
     * An entry on stage the member may score; the same refusal for one that does not exist.
     */
    private static function judged(Show $show, string $entry, string $judge): Entry
    {
        $found = $show->registrations->entry($entry);

        return Status::Registered === $show->registrations->statusOf($entry) && self::mayScore($show, $found, $judge) ? $found : throw UnknownEntry::named($show->contest->id, $entry);
    }

    private function board(Show $show, string $division): ReviewBoard
    {
        $campaign = $this->campaign($show, $division);
        $campaigns = new InMemoryCampaignStore();
        $campaigns->save($campaign);

        $proposals = new InMemoryProposalStore();
        $reviews = new InMemoryReviewStore();

        foreach (Jury::proposals($show->registrations, $division) as $proposal) {
            $proposals->save($proposal);

            $entry = $show->registrations->entry($proposal->id);

            foreach ($show->scores[$proposal->id] ?? [] as $judge => $sheet) {
                // A judge who joined the entry after scoring it no longer counts.
                if (self::mayScore($show, $entry, (string) $judge)) {
                    $reviews->save(new Review($campaign->id, $proposal->id, (string) $judge, $this->given($sheet->scores), $sheet->givenAt));
                }
            }
        }

        return new ReviewBoard($campaigns, $proposals, $reviews, $this->clock);
    }

    /**
     * @param array<string, int> $scores by criterion
     *
     * @return list<Score>
     */
    private function given(array $scores): array
    {
        $given = [];

        foreach ($scores as $criterion => $value) {
            $given[] = new Score($criterion, $value);
        }

        return $given;
    }

    private function campaign(Show $show, string $division): Campaign
    {
        $opens = $show->timetable->judgingOpens ?? throw ContestRefused::noJudging();
        $closes = $show->timetable->judgingCloses ?? throw ContestRefused::noJudging();

        return Jury::campaign($show->contest, $division, new Schedule([
            new PhaseWindow(Phase::Review, $opens, $closes),
            new PhaseWindow(Phase::Deliberation, $closes, $closes->add(new DateInterval(self::DELIBERATION))),
        ]));
    }
}
