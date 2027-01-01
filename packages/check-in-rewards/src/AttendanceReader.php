<?php

declare(strict_types=1);

namespace Tilttek\CheckInRewards;

use Phil\Resource\ResourceReference;
use Tilttek\Activity\Filter;
use Tilttek\Activity\Journal;
use Tilttek\CheckInRewards\Exception\AccessDenied;

/**
 * Reads a member's attendance for that member, from the totals of the journal. There is no other reading: no ranking
 * of attendance, no list of who came, nothing that shows the habits of someone else.
 */
final readonly class AttendanceReader
{
    private const int PAGE = 500;

    public function __construct(
        private Journal $journal,
    ) {
    }

    /**
     * The member's attendance — of the event when one is given —, read by the member themselves. The weeks are
     * always those of every event, even when one is given: a week spans events.
     *
     * @throws AccessDenied when the viewer is not the member
     */
    public function summary(ResourceReference $viewer, ResourceReference $member, ?ResourceReference $event = null): AttendanceSummary
    {
        if (!$viewer->equals($member)) {
            throw AccessDenied::toAttendanceOf($viewer->toString(), $member->toString());
        }

        $filter = Filter::all()->member($member);
        $ofEvent = $event instanceof ResourceReference ? $filter->object($event) : $filter;

        return new AttendanceSummary(
            $this->journal->totals($ofEvent->verbs(AttendanceVerbs::SESSION))->count,
            $event instanceof ResourceReference ? $this->journal->totals($ofEvent->verbs(AttendanceVerbs::DAY))->count : $this->different($filter->verbs(AttendanceVerbs::DAY), 'day'),
            $event instanceof ResourceReference ? $this->journal->totals($ofEvent->verbs(AttendanceVerbs::PLACE))->count : $this->different($filter->verbs(AttendanceVerbs::PLACE), 'place'),
            $this->journal->totals($filter->verbs(AttendanceVerbs::WEEK))->count,
        );
    }

    /**
     * How many different values the activities hold: a first time is recorded for each event, and a day or a place may
     * be seen at several.
     */
    private function different(Filter $filter, string $name): int
    {
        $values = [];
        $after = 0;

        do {
            $entries = $this->journal->read($after, self::PAGE, $filter);

            foreach ($entries as $entry) {
                $after = $entry->position;
                $key = $entry->activity->key->value;

                if ($entry->isCancellation()) {
                    unset($values[$key]);
                } else {
                    $values[$key] = $entry->activity->context->get($name);
                }
            }
        } while (self::PAGE === \count($entries));

        return \count(array_unique($values));
    }
}
