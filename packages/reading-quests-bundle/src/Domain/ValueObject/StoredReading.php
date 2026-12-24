<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Domain\ValueObject;

use Phil\ReadingProgress\Progress;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuests\ReadingActivities;
use Tilttek\ReadingQuests\ReadingTotal;

/**
 * One reading of one book by one reader as it is stored: its number, from 1, the progress of `phil/reading-progress`,
 * the version the store compares before it writes, 0 for a reading not stored yet, and what the book counted when the
 * reading started, null until its first position, or for a reading stored before the totals were.
 */
final readonly class StoredReading
{
    public function __construct(
        public int $reading,
        public Progress $progress,
        public int $version = 0,
        public ?ReadingTotal $total = null,
    ) {
        if ($reading < 1 || $reading > ReadingActivities::MAX_READINGS) {
            throw InvalidReadingQuest::because(\sprintf('A reading is numbered 1 to %d; %d is not.', ReadingActivities::MAX_READINGS, $reading));
        }

        if ($version < 0) {
            throw InvalidReadingQuest::because(\sprintf('A stored reading has a version from 0; %d is not.', $version));
        }
    }

    /**
     * The first reading of a book the reader has not opened.
     */
    public static function first(): self
    {
        return new self(1, Progress::none());
    }

    /**
     * The same reading at a new progress, still at the version it was read at and counted on the total it started with;
     * the total given is kept by a reading that has none.
     */
    public function withProgress(Progress $progress, ?ReadingTotal $total = null): self
    {
        return new self($this->reading, $progress, $this->version, $this->total ?? $total);
    }

    /**
     * The next reading of the same book, not stored yet and not started: the measure of the day counts it.
     *
     * @throws InvalidReadingQuest when this reading is the last one a reader may have
     */
    public function next(): self
    {
        return new self($this->reading + 1, Progress::none());
    }
}
