<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest;

use DateTimeImmutable;
use DateTimeZone;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\Exception\UnknownEntry;

/**
 * A costume contest: an identifier, a name, its divisions in the order they go on stage, the window registrations are
 * open in, how many entries one person may be part of, and the seconds the stage takes to change between two entries.
 * Instants are kept in UTC.
 */
final readonly class Contest
{
    public const int MAX_NAME = 200;

    public const int MAX_DIVISIONS = 20;

    public const int MAX_ENTRIES_PER_PERSON = 10;

    public const int MAX_CHANGEOVER_SECONDS = 600;

    public string $id;

    public string $name;

    /** @var non-empty-list<Division> */
    public array $divisions;

    public DateTimeImmutable $opens;

    public DateTimeImmutable $closes;

    /**
     * @param list<Division> $divisions
     *
     * @throws InvalidCosplayContest when the identifier or the name is out of its shape, the divisions are none, too
     *                               many or not distinct, the window does not close after it opens, or a bound is out
     *                               of its range
     */
    public function __construct(
        string $id,
        string $name,
        array $divisions,
        DateTimeImmutable $opens,
        DateTimeImmutable $closes,
        public int $entriesPerPerson = 1,
        public int $changeoverSeconds = 30,
    ) {
        $this->id = Text::identifier($id, 'A contest identifier');
        $this->name = Text::line($name, 'The name of a contest', self::MAX_NAME);

        if ([] === $divisions || \count($divisions) > self::MAX_DIVISIONS) {
            throw InvalidCosplayContest::because(\sprintf('Contest "%s" has 1 to %d divisions.', $id, self::MAX_DIVISIONS));
        }

        $seen = [];

        foreach ($divisions as $division) {
            if (isset($seen[$division->id])) {
                throw InvalidCosplayContest::because(\sprintf('Contest "%s" holds the division "%s" twice.', $id, $division->id));
            }

            $seen[$division->id] = $division->id;
        }

        $this->divisions = $divisions;
        $utc = new DateTimeZone('UTC');
        $this->opens = $opens->setTimezone($utc);
        $this->closes = $closes->setTimezone($utc);

        if ($this->closes <= $this->opens) {
            throw InvalidCosplayContest::because(\sprintf('The registrations of contest "%s" close after they open.', $id));
        }

        if ($entriesPerPerson < 1 || $entriesPerPerson > self::MAX_ENTRIES_PER_PERSON) {
            throw InvalidCosplayContest::because(\sprintf('A person is part of 1 to %d entries of contest "%s".', self::MAX_ENTRIES_PER_PERSON, $id));
        }

        if ($changeoverSeconds < 0 || $changeoverSeconds > self::MAX_CHANGEOVER_SECONDS) {
            throw InvalidCosplayContest::because(\sprintf('The stage of contest "%s" changes between two entries in 0 to %d seconds.', $id, self::MAX_CHANGEOVER_SECONDS));
        }
    }

    /**
     * @throws UnknownEntry when the contest has no such division
     */
    public function division(string $id): Division
    {
        return array_find($this->divisions, static fn (Division $division): bool => $division->id === $id) ?? throw UnknownEntry::division($this->id, $id);
    }

    /**
     * Whether registrations are open at this instant: from the opening, included, to the closing, excluded.
     */
    public function isOpenAt(DateTimeImmutable $now): bool
    {
        return $now >= $this->opens && $now < $this->closes;
    }
}
