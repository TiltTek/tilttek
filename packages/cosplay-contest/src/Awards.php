<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest;

use Phil\ProposalReview\Standing;
use Tilttek\CosplayContest\Exception\UnknownEntry;

/**
 * The awards of a contest, from the standings of the jury's campaigns and the count of the public vote. Only a
 * registered entry of the division, with enough scores, is ranked; entries with the same score share their award.
 * The best in show, when the contest gives one, leaves its division's awards to the others.
 */
final readonly class Awards
{
    private function __construct()
    {
    }

    /**
     * The awards: the best in show, then each division in the contest's order — its winner, then its runner-up —,
     * then the people's choice.
     *
     * @param array<array-key, iterable<Standing>> $standings the standings of each division's campaign, by division
     *
     * @return list<Award>
     *
     * @throws UnknownEntry when the standings name a division the contest does not have
     */
    public static function decide(Registrations $registrations, array $standings, ?PublicVoteResult $publicVote = null, bool $bestInShow = true): array
    {
        $scores = [];

        foreach ($standings as $division => $list) {
            $division = $registrations->contest->division((string) $division)->id;
            $scores[$division] = self::eligible($registrations, $division, $list);
        }

        $awards = [];
        $taken = [];

        if ($bestInShow && null !== $best = self::top(array_merge([], ...array_values($scores)))) {
            $awards[] = new Award(AwardKind::BestInShow, null, $best[0], $best[1]);
            $taken = $best[0];
        }

        foreach ($registrations->contest->divisions as $division) {
            $left = self::without($scores[$division->id] ?? [], $taken);
            $winner = self::top($left);

            if (null !== $winner) {
                $awards[] = new Award(AwardKind::DivisionWinner, $division->id, $winner[0], $winner[1]);
                $runnerUp = self::top(self::without($left, $winner[0]));

                if (null !== $runnerUp) {
                    $awards[] = new Award(AwardKind::DivisionRunnerUp, $division->id, $runnerUp[0], $runnerUp[1]);
                }
            }
        }

        if ($publicVote instanceof PublicVoteResult && [] !== $winners = $publicVote->winners()) {
            $awards[] = new Award(AwardKind::PeoplesChoice, null, $winners, $publicVote->result->standings[0]->score);
        }

        return $awards;
    }

    /**
     * @param iterable<Standing> $standings
     *
     * @return list<array{string, float}>
     */
    private static function eligible(Registrations $registrations, string $division, iterable $standings): array
    {
        $scores = [];

        foreach ($standings as $standing) {
            $id = $standing->proposal;

            if (null !== $standing->score && $standing->enoughReviews && $registrations->has($id) && Status::Registered === $registrations->statusOf($id) && $registrations->entry($id)->division === $division) {
                $scores[] = [$id, $standing->score];
            }
        }

        return $scores;
    }

    /**
     * The entries of the best score, in their order, and that score; null when there is none.
     *
     * @param list<array{string, float}> $scores
     *
     * @return array{non-empty-list<string>, float}|null
     */
    private static function top(array $scores): ?array
    {
        if ([] === $scores) {
            return null;
        }

        [$first, $best] = $scores[0];
        $entries = [$first];

        foreach (\array_slice($scores, 1) as [$id, $score]) {
            if ($score > $best) {
                $best = $score;
                $entries = [$id];
            } elseif ($score === $best) {
                $entries[] = $id;
            }
        }

        return [$entries, $best];
    }

    /**
     * @param list<array{string, float}> $scores
     * @param list<string>               $taken
     *
     * @return list<array{string, float}>
     */
    private static function without(array $scores, array $taken): array
    {
        return array_values(array_filter($scores, static fn (array $score): bool => !\in_array($score[0], $taken, true)));
    }
}
