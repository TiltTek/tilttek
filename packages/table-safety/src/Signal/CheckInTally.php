<?php

declare(strict_types=1);

namespace Tilttek\TableSafety\Signal;

use DateTimeImmutable;

/**
 * The answers to the last check-in of a table, counted without saying who gave which: how many are all good, unsure
 * or not okay among those that name it. Without a check-in, nothing is counted.
 */
final readonly class CheckInTally
{
    private function __construct(
        public ?DateTimeImmutable $askedAt,
        public int $allGood,
        public int $unsure,
        public int $notOkay,
    ) {
    }

    /**
     * The tally of a check-in from the number of each answer to it, by the value of their kind; nothing without one.
     *
     * @param array<string, int> $counts
     */
    public static function counted(?Signal $checkIn, array $counts = []): self
    {
        if (!$checkIn instanceof Signal) {
            return new self(null, 0, 0, 0);
        }

        return new self($checkIn->raisedAt, $counts[SignalKind::AllGood->value] ?? 0, $counts[SignalKind::Unsure->value] ?? 0, $counts[SignalKind::NotOkay->value] ?? 0);
    }

    public function answers(): int
    {
        return $this->allGood + $this->unsure + $this->notOkay;
    }

    /**
     * Whether someone asked to slow down or stop.
     */
    public function needsAttention(): bool
    {
        return $this->unsure + $this->notOkay > 0;
    }
}
