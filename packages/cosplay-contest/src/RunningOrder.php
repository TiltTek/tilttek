<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest;

use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\Exception\UnknownEntry;

/**
 * The order the registered entries go on stage: division by division, each division in one block, with the stage
 * changeover of the contest between two entries and a break between two divisions. The order within a division is
 * drawn from a seed, the same every time for the same seed and entries, so anyone holding the seed can draw it again
 * and check it. It is immutable: `moveTo()` and `scratch()` give new orders.
 */
final readonly class RunningOrder
{
    public const int MAX_SEED = 200;

    public const int MAX_BREAK_SECONDS = 3_600;

    /**
     * @param list<Entry> $entries in the order they go on stage
     */
    private function __construct(
        public Contest $contest,
        private array $entries,
        public int $breakSeconds,
    ) {
    }

    /**
     * Draws the order of the registered entries: the divisions in the order given, the contest's by default, a
     * division left out going on stage another time; the entries of each division shuffled by the seed.
     *
     * @param list<string>|null $divisions
     *
     * @throws InvalidCosplayContest when the seed is out of its shape, a division is named twice, or the break is out of
     *                               its range
     * @throws UnknownEntry          when the contest has no division named
     */
    public static function draw(Registrations $registrations, string $seed, ?array $divisions = null, int $breakSeconds = 0): self
    {
        Text::line($seed, 'The seed of a running order', self::MAX_SEED);
        $entries = [];

        foreach (self::divisions($registrations->contest, $divisions) as $division) {
            $block = [];

            foreach ($registrations->registered($division) as $entry) {
                $block[hash('sha256', $seed."\0".$entry->id)] = $entry;
            }

            ksort($block, \SORT_STRING);
            array_push($entries, ...array_values($block));
        }

        return self::checked($registrations->contest, $entries, $breakSeconds);
    }

    /**
     * Restores an order as a stored form keeps it: registered entries, each once, each division in one block.
     *
     * @param list<string> $ids
     *
     * @throws InvalidCosplayContest when an entry is not registered or named twice, a division is split, or the break
     *                               is out of its range
     */
    public static function of(Registrations $registrations, array $ids, int $breakSeconds = 0): self
    {
        $entries = [];
        $seen = [];
        $closed = [];
        $current = null;

        foreach ($ids as $id) {
            if (!$registrations->has($id) || Status::Registered !== $registrations->statusOf($id)) {
                throw InvalidCosplayContest::because(\sprintf('Contest "%s" has no registered entry "%s" to put on stage.', $registrations->contest->id, Text::shown($id)));
            }

            if (isset($seen[$id])) {
                throw InvalidCosplayContest::because(\sprintf('The running order of contest "%s" names the entry "%s" twice.', $registrations->contest->id, $id));
            }

            $seen[$id] = $id;
            $entry = $registrations->entry($id);

            if ($entry->division !== $current) {
                if (isset($closed[$entry->division])) {
                    throw InvalidCosplayContest::because(\sprintf('The running order of contest "%s" splits the division "%s".', $registrations->contest->id, $entry->division));
                }

                $closed[$entry->division] = $entry->division;
                $current = $entry->division;
            }

            $entries[] = $entry;
        }

        return self::checked($registrations->contest, $entries, $breakSeconds);
    }

    /**
     * Every slot, in the order the entries go on stage.
     *
     * @return list<Slot>
     */
    public function slots(): array
    {
        $slots = [];
        $second = 0;
        $previous = null;

        foreach ($this->entries as $index => $entry) {
            if (null !== $previous) {
                $second += $this->contest->changeoverSeconds + ($previous->division === $entry->division ? 0 : $this->breakSeconds);
            }

            $slots[] = new Slot($index + 1, $entry, $second, $entry->stageSeconds);
            $second += $entry->stageSeconds;
            $previous = $entry;
        }

        return $slots;
    }

    /**
     * The identifiers of the entries, in the order they go on stage.
     *
     * @return list<string>
     */
    public function ids(): array
    {
        return array_map(static fn (Entry $entry): string => $entry->id, $this->entries);
    }

    /**
     * @throws UnknownEntry when the order holds no such entry
     */
    public function slotOf(string $id): Slot
    {
        return array_find($this->slots(), static fn (Slot $slot): bool => $slot->entry->id === $id) ?? throw UnknownEntry::named($this->contest->id, $id);
    }

    /**
     * The seconds the show lasts, from the first entry on stage to the last one off.
     */
    public function seconds(): int
    {
        $slots = $this->slots();

        return [] === $slots ? 0 : $slots[\count($slots) - 1]->endsAt();
    }

    /**
     * Moves an entry to another position, within the block of its division.
     *
     * @throws UnknownEntry          when the order holds no such entry
     * @throws InvalidCosplayContest when the position is outside the block of the entry's division
     */
    public function moveTo(string $id, int $position): self
    {
        $from = $this->indexOf($id);
        $division = $this->entries[$from]->division;
        $first = $from;
        $last = $from;

        foreach ($this->entries as $index => $entry) {
            if ($entry->division === $division) {
                $first = min($first, $index);
                $last = max($last, $index);
            }
        }

        if ($position < $first + 1 || $position > $last + 1) {
            throw InvalidCosplayContest::because(\sprintf('Entry "%s" moves within its division "%s", from position %d to %d.', $id, $division, $first + 1, $last + 1));
        }

        $entries = $this->entries;
        $moved = array_splice($entries, $from, 1);
        array_splice($entries, $position - 1, 0, $moved);

        return new self($this->contest, $entries, $this->breakSeconds);
    }

    /**
     * Takes an entry out of the order, as one that does not show up; the entries after it move up.
     *
     * @throws UnknownEntry when the order holds no such entry
     */
    public function scratch(string $id): self
    {
        $entries = $this->entries;
        array_splice($entries, $this->indexOf($id), 1);

        return new self($this->contest, $entries, $this->breakSeconds);
    }

    /**
     * @param list<string>|null $divisions
     *
     * @return list<string>
     *
     * @throws InvalidCosplayContest|UnknownEntry
     */
    private static function divisions(Contest $contest, ?array $divisions): array
    {
        if (null === $divisions) {
            return array_map(static fn (Division $division): string => $division->id, $contest->divisions);
        }

        $seen = [];

        foreach ($divisions as $division) {
            $contest->division($division);

            if (isset($seen[$division])) {
                throw InvalidCosplayContest::because(\sprintf('The running order of contest "%s" names the division "%s" twice.', $contest->id, $division));
            }

            $seen[$division] = $division;
        }

        return $divisions;
    }

    /**
     * @param list<Entry> $entries
     *
     * @throws InvalidCosplayContest
     */
    private static function checked(Contest $contest, array $entries, int $breakSeconds): self
    {
        if ($breakSeconds < 0 || $breakSeconds > self::MAX_BREAK_SECONDS) {
            throw InvalidCosplayContest::because(\sprintf('The break between two divisions of contest "%s" is 0 to %d seconds.', $contest->id, self::MAX_BREAK_SECONDS));
        }

        return new self($contest, $entries, $breakSeconds);
    }

    /**
     * @throws UnknownEntry
     */
    private function indexOf(string $id): int
    {
        foreach ($this->entries as $index => $entry) {
            if ($entry->id === $id) {
                return $index;
            }
        }

        throw UnknownEntry::named($this->contest->id, $id);
    }
}
