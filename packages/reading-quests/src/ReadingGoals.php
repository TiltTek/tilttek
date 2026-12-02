<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests;

use DateTimeImmutable;
use DateTimeZone;
use Phil\Resource\InvalidResource;
use Phil\Resource\ResourceReference;
use Psr\Clock\ClockInterface;
use Tilttek\Activity\Filter;
use Tilttek\Activity\Journal;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;

/**
 * Reads a reader's progress on a yearly goal from the activity journal: the year runs from 1 January to 1 January in
 * the site's timezone. It keeps no state.
 */
final readonly class ReadingGoals
{
    private DateTimeZone $timezone;

    public function __construct(
        private Journal $journal,
        private ClockInterface $clock,
        ?DateTimeZone $timezone = null,
    ) {
        $this->timezone = $timezone ?? new DateTimeZone('UTC');
    }

    /**
     * @param string $member the reader, as the resource reference the activities carry: `member:44`
     *
     * @throws InvalidReadingQuest when the member is not a resource reference
     */
    public function progress(string $member, ReadingGoal $goal): GoalProgress
    {
        try {
            $reference = ResourceReference::fromString($member);
        } catch (InvalidResource $invalidResource) {
            throw InvalidReadingQuest::because(\sprintf('The reader "%s" is not a resource reference such as "member:44".', $member), $invalidResource);
        }

        $start = new DateTimeImmutable(\sprintf('%04d-01-01 00:00:00', $goal->year), $this->timezone);
        $end = new DateTimeImmutable(\sprintf('%04d-01-01 00:00:00', $goal->year + 1), $this->timezone);
        $totals = $this->journal->totals(Filter::all()->member($reference)->verbs($goal->verb())->since($start)->until($end));
        $done = $goal->unit instanceof ReadingUnit ? $totals->quantity : $totals->count;

        return new GoalProgress($done, $goal->target, $this->expected($goal->target, $start->getTimestamp(), $end->getTimestamp(), $this->clock->now()->getTimestamp()));
    }

    private function expected(int $target, int $start, int $end, int $now): int
    {
        return intdiv($target * max(0, min($now, $end) - $start), $end - $start);
    }
}
