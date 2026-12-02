<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests;

use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;

/**
 * A reader's goal for a calendar year: a number of books finished, or an amount of pages or minutes read. The
 * application keeps it with the reader; changing the target during the year loses nothing, since the progress is read
 * again from the journal.
 */
final readonly class ReadingGoal
{
    public const int FIRST_YEAR = 1970;

    public const int LAST_YEAR = 9998;

    public const int MAX_TARGET = 1_000_000_000;

    private function __construct(
        public int $year,
        public int $target,
        public ?ReadingUnit $unit,
    ) {
        if ($year < self::FIRST_YEAR || $year > self::LAST_YEAR) {
            throw InvalidReadingQuest::because(\sprintf('A goal is for a year from %d to %d; %d is not.', self::FIRST_YEAR, self::LAST_YEAR, $year));
        }

        if ($target < 1 || $target > self::MAX_TARGET) {
            throw InvalidReadingQuest::because(\sprintf('A goal asks for 1 to %d; %d is not.', self::MAX_TARGET, $target));
        }
    }

    /**
     * Finish `$books` books during `$year`.
     *
     * @throws InvalidReadingQuest
     */
    public static function books(int $year, int $books): self
    {
        return new self($year, $books, null);
    }

    /**
     * Read `$amount` pages or minutes during `$year`.
     *
     * @throws InvalidReadingQuest
     */
    public static function amount(int $year, int $amount, ReadingUnit $unit): self
    {
        return new self($year, $amount, $unit);
    }

    /**
     * The same goal with another target, as a reader raises or lowers it during the year.
     *
     * @throws InvalidReadingQuest
     */
    public function withTarget(int $target): self
    {
        return new self($this->year, $target, $this->unit);
    }

    /**
     * The verb the goal counts.
     */
    public function verb(): string
    {
        return $this->unit instanceof ReadingUnit ? ReadingVerbs::READ : ReadingVerbs::FINISHED;
    }
}
