<?php

declare(strict_types=1);

namespace Tilttek\Quests\Schedule;

use DateTimeImmutable;
use Override;
use Tilttek\Quests\Exception\InvalidQuest;

/**
 * A quest that comes back each day of the club, from one rollover to the next: accomplished once a day, its progress
 * starting over at the rollover. Each occurrence is named by its day, `2026-12-10`, and closes when the quest comes
 * back, at the next rollover in the club's timezone. An opening and a closing, either left open, bound the days it
 * comes back on, cutting the first and the last.
 */
final readonly class Daily implements Schedule
{
    public function __construct(
        public Rollover $rollover,
        public ?DateTimeImmutable $opensAt = null,
        public ?DateTimeImmutable $closesAt = null,
    ) {
        if ($opensAt instanceof DateTimeImmutable && $closesAt instanceof DateTimeImmutable && $closesAt <= $opensAt) {
            throw InvalidQuest::because('A daily quest stops coming back after it starts.');
        }
    }

    #[Override]
    public function occurrenceAt(DateTimeImmutable $moment): ?Occurrence
    {
        if (($this->opensAt instanceof DateTimeImmutable && $moment < $this->opensAt) || ($this->closesAt instanceof DateTimeImmutable && $moment >= $this->closesAt)) {
            return null;
        }

        $day = $this->rollover->dayOf($moment);
        $end = $this->rollover->endOf($day);

        return new Occurrence($day, max($this->rollover->startOf($day), $this->opensAt), min($end, $this->closesAt ?? $end));
    }
}
