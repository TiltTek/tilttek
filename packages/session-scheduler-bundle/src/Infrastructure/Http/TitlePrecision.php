<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Http;

use Tilttek\SessionSchedulerBundle\Application\SeriesSession;

/**
 * What the title of a session says of its start, so that two sessions of a campaign never share one: the day, then the
 * time when the day is not enough, then the offset from UTC for the hour a change of clocks repeats.
 *
 * @internal
 */
enum TitlePrecision
{
    case Day;
    case Time;
    case Offset;

    /**
     * @param list<SeriesSession> $others the sessions the title must differ from, the session itself included or not
     */
    public static function among(SeriesSession $read, array $others): self
    {
        $start = $read->session->startsAt;
        $precision = self::Day;

        foreach ($others as $other) {
            $otherStart = $other->session->startsAt;

            if ($other->session->id === $read->session->id || $other->series->campaign !== $read->series->campaign || $otherStart->format('Y-m-d') !== $start->format('Y-m-d')) {
                continue;
            }

            if ($otherStart->format('H:i') === $start->format('H:i') && $otherStart->getOffset() !== $start->getOffset()) {
                return self::Offset;
            }

            $precision = self::Time;
        }

        return $precision;
    }
}
