<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest;

use Phil\ProposalReview\Aggregation;
use Phil\ProposalReview\Campaign;
use Phil\ProposalReview\Criterion;
use Phil\ProposalReview\Exception\InvalidInput;
use Phil\ProposalReview\Proposal;
use Phil\ProposalReview\ReviewPolicy;
use Phil\ProposalReview\Schedule;
use Phil\ProposalReview\Visibility;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\Exception\UnknownEntry;

/**
 * The jury of a contest on phil/proposal-review: one campaign for each division, its proposals the registered entries
 * of the division, their contestants as authors, so that a judge is never asked to score an entry they are part of.
 * The pre-judging of craftsmanship, before the show, is the review phase of the campaign; the scores of the stage
 * walk are added during the same phase.
 */
final class Jury
{
    private function __construct()
    {
    }

    /**
     * The usual grid: craftsmanship counts three, accuracy to the character two, presentation on stage one, each from
     * 0 to 10.
     *
     * @return non-empty-list<Criterion>
     */
    public static function criteria(): array
    {
        return [
            new Criterion('craftsmanship', weight: 3, min: 0, max: 10),
            new Criterion('accuracy', weight: 2, min: 0, max: 10),
            new Criterion('presentation', weight: 1, min: 0, max: 10),
        ];
    }

    /**
     * The usual policy: the judges see the contestants on stage, so the review is not blind; three scores an entry,
     * their mean, no judge seeing the others' scores, and every judge free to score every entry.
     */
    public static function policy(): ReviewPolicy
    {
        return new ReviewPolicy(blind: false, minReviews: 3, aggregation: Aggregation::Mean, visibility: Visibility::Never, assignedOnly: false);
    }

    /**
     * The identifier of the campaign of a division: the contest's and the division's, joined by a dot.
     *
     * @throws UnknownEntry when the contest has no such division
     */
    public static function campaignId(Contest $contest, string $division): string
    {
        return $contest->id.'.'.$contest->division($division)->id;
    }

    /**
     * The campaign of a division, on the schedule given, with the usual grid and policy unless others are given.
     *
     * @param list<Criterion>|null $criteria
     *
     * @throws UnknownEntry          when the contest has no such division
     * @throws InvalidCosplayContest when phil/proposal-review refuses the criteria
     */
    public static function campaign(Contest $contest, string $division, Schedule $schedule, ?array $criteria = null, ?ReviewPolicy $policy = null): Campaign
    {
        $id = self::campaignId($contest, $division);

        try {
            return new Campaign($id, $schedule, $criteria ?? self::criteria(), $policy ?? self::policy());
        } catch (InvalidInput $invalidInput) {
            throw InvalidCosplayContest::from($invalidInput);
        }
    }

    /**
     * The proposals of a division: its registered entries, each with its contestants as authors.
     *
     * @return list<Proposal>
     *
     * @throws UnknownEntry when the contest has no such division
     */
    public static function proposals(Registrations $registrations, string $division): array
    {
        $campaign = self::campaignId($registrations->contest, $division);

        return array_map(static fn (Entry $entry): Proposal => new Proposal($campaign, $entry->id, $entry->contestants), $registrations->registered($division));
    }
}
