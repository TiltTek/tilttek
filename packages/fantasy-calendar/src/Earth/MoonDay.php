<?php

declare(strict_types=1);

namespace Tilttek\FantasyCalendar\Earth;

use DateTimeImmutable;

/**
 * The moon over a place during one civil day, as {@see MoonHorizon::day()} finds it. The moon rises some fifty minutes
 * later each day, so a day may have a rise without a set, a set without a rise, or the set before the rise.
 */
final readonly class MoonDay
{
    /**
     * @param ?DateTimeImmutable $rise the first rise of the day, in the time zone of the day
     * @param ?DateTimeImmutable $set  the first set of the day, in the time zone of the day
     */
    public function __construct(
        public MoonPresence $presence,
        public ?DateTimeImmutable $rise,
        public ?DateTimeImmutable $set,
    ) {
    }
}
