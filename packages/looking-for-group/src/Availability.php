<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup;

use DateTimeImmutable;
use DateTimeZone;
use Tilttek\LookingForGroup\Exception\InvalidPost;

/**
 * When someone can play, every week, in their own time zone: what two posts compare before anyone applies.
 *
 * Two availabilities are compared on the same week in UTC, each slot shifted by the offset its time zone has at the
 * moment asked, so that a summer time in one zone and not in the other is counted for the week it applies to.
 */
final readonly class Availability
{
    public const int MAX_SLOTS = 28;

    public const int MINUTES_PER_WEEK = 7 * WeeklySlot::MINUTES_PER_DAY;

    /**
     * @param list<WeeklySlot> $slots
     */
    private function __construct(
        public DateTimeZone $timeZone,
        public array $slots,
    ) {
    }

    /**
     * @param list<WeeklySlot> $slots
     *
     * @throws InvalidPost when there is no slot, or more than {@see self::MAX_SLOTS}
     */
    public static function in(DateTimeZone $timeZone, array $slots): self
    {
        if ([] === $slots || \count($slots) > self::MAX_SLOTS) {
            throw InvalidPost::because(\sprintf('An availability has 1 to %d slots.', self::MAX_SLOTS));
        }

        return new self($timeZone, $slots);
    }

    /**
     * The minutes of the week both can play, on the week of `$at`.
     */
    public function overlapWith(self $other, DateTimeImmutable $at): int
    {
        $overlap = 0;
        $others = $other->utcIntervals($at);

        foreach ($this->utcIntervals($at) as [$start, $end]) {
            foreach ($others as [$otherStart, $otherEnd]) {
                $overlap += max(0, min($end, $otherEnd) - max($start, $otherStart));
            }
        }

        return $overlap;
    }

    /**
     * The slots as minutes of the UTC week, merged so that two slots covering the same minute count it once, and cut
     * at the end of the week when the offset carries one past it.
     *
     * @return list<array{int, int}>
     */
    private function utcIntervals(DateTimeImmutable $at): array
    {
        $offset = intdiv($this->timeZone->getOffset($at), 60);
        $intervals = [];

        foreach ($this->slots as $slot) {
            $start = (($slot->weekStart() - $offset) % self::MINUTES_PER_WEEK + self::MINUTES_PER_WEEK) % self::MINUTES_PER_WEEK;
            $end = $start + $slot->length();

            if ($end > self::MINUTES_PER_WEEK) {
                $intervals[] = [$start, self::MINUTES_PER_WEEK];
                $intervals[] = [0, $end - self::MINUTES_PER_WEEK];
            } else {
                $intervals[] = [$start, $end];
            }
        }

        sort($intervals);
        $merged = [];

        foreach ($intervals as [$start, $end]) {
            $last = array_key_last($merged);

            if (null !== $last && $start <= $merged[$last][1]) {
                $merged[$last][1] = max($merged[$last][1], $end);
            } else {
                $merged[] = [$start, $end];
            }
        }

        return $merged;
    }
}
