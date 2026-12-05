<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline;

use DateTimeInterface;
use Tilttek\FantasyCalendar\Calendar;
use Tilttek\FantasyCalendar\Day;
use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;
use Tilttek\LarpTimeline\Exception\UnknownEntry;

/**
 * The timeline of a world: up to 10 000 entries dated in its calendar, each checked against it when it joins. It lists
 * them in the order of the world or as they were added, says where an entry stands on a day, and finds the entries of
 * a range of days, of a plot or a character, or that a viewer reads. It is immutable.
 */
final readonly class Timeline
{
    public const int MAX_ENTRIES = 10_000;

    /**
     * @param array<string, Extent> $extents by entry identifier, in the order they were added
     */
    private function __construct(public Calendar $calendar, private array $extents)
    {
    }

    /**
     * A timeline of these entries, built at once.
     *
     * @throws InvalidLarpTimeline when there are more than 10 000 entries, an identifier twice, or an entry the calendar
     *                             does not hold
     */
    public static function of(Calendar $calendar, Entry ...$entries): self
    {
        if (\count($entries) > self::MAX_ENTRIES) {
            throw InvalidLarpTimeline::because(\sprintf('A timeline holds at most %d entries; it is given %d.', self::MAX_ENTRIES, \count($entries)));
        }

        $extents = [];

        foreach ($entries as $entry) {
            if (isset($extents[$entry->id])) {
                throw InvalidLarpTimeline::because(\sprintf('A timeline holds each entry once; "%s" is given twice.', $entry->id));
            }

            $extents[$entry->id] = Extent::of($entry, $calendar);
        }

        return new self($calendar, $extents);
    }

    /**
     * The timeline with this entry, in the place of the one of the same identifier or added last.
     *
     * @throws InvalidLarpTimeline when the timeline is full, or the calendar does not hold the entry
     */
    public function with(Entry $entry): self
    {
        if (!isset($this->extents[$entry->id]) && \count($this->extents) >= self::MAX_ENTRIES) {
            throw InvalidLarpTimeline::because(\sprintf('A timeline holds at most %d entries; "%s" does not fit.', self::MAX_ENTRIES, $entry->id));
        }

        $extents = $this->extents;
        $extents[$entry->id] = Extent::of($entry, $this->calendar);

        return new self($this->calendar, $extents);
    }

    /**
     * @throws UnknownEntry when the timeline holds no entry of that identifier
     */
    public function without(string $id): self
    {
        $this->extent($id);
        $extents = $this->extents;
        unset($extents[$id]);

        return new self($this->calendar, $extents);
    }

    public function has(string $id): bool
    {
        return isset($this->extents[$id]);
    }

    /**
     * @throws UnknownEntry when the timeline holds no entry of that identifier
     */
    public function get(string $id): Entry
    {
        return $this->extent($id)->entry;
    }

    /**
     * The days of the dated bounds of an entry: from the first day of its start to the last day of its end, a bound
     * open or unknown taking the days of the other.
     *
     * @throws UnknownEntry when the timeline holds no entry of that identifier
     */
    public function span(string $id): Span
    {
        return $this->extent($id)->span();
    }

    public function count(): int
    {
        return \count($this->extents);
    }

    /**
     * Every entry in the order of the world: by start, an open start first, an unknown start at its end; then by end;
     * then as added.
     *
     * @return list<Entry>
     */
    public function entries(): array
    {
        return $this->entriesOf($this->sorted($this->extents));
    }

    /**
     * Every entry in the order it was added; an entry replaced keeps its place.
     *
     * @return list<Entry>
     */
    public function entriesAsAdded(): array
    {
        return $this->entriesOf(array_values($this->extents));
    }

    /**
     * Where an entry stands on a day of the world.
     *
     * @throws UnknownEntry        when the timeline holds no entry of that identifier
     * @throws InvalidLarpTimeline when the day belongs to another calendar
     */
    public function statusOn(string $id, Day $day): Status
    {
        $extent = $this->extent($id);

        return $extent->statusOn($this->own($day)->number);
    }

    /**
     * The entries that may cover a day of the range, both days included, in the order of the world; an open or
     * unknown bound reaches as far as it may.
     *
     * @return list<Entry>
     *
     * @throws InvalidLarpTimeline when a day belongs to another calendar, or the range ends before it starts
     */
    public function between(Day $from, Day $to): array
    {
        $first = $this->own($from)->number;
        $last = $this->own($to)->number;

        if ($last < $first) {
            throw InvalidLarpTimeline::because(\sprintf('A range of days ends on or after its first day; %d comes before %d.', $last, $first));
        }

        return $this->sortedWhere(static fn (Extent $extent): bool => $extent->from() <= $last && $extent->to() >= $first);
    }

    /**
     * The entries linked to a plot, a character or a page, in the order of the world.
     *
     * @return list<Entry>
     */
    public function involving(Link $link): array
    {
        return $this->sortedWhere(static fn (Extent $extent): bool => $extent->entry->isLinkedTo($link));
    }

    /**
     * The entries a viewer reads at that moment, in the order of the world.
     *
     * @return list<Entry>
     */
    public function seenBy(Viewer $viewer, DateTimeInterface $at): array
    {
        return $this->sortedWhere(static fn (Extent $extent): bool => $extent->entry->isSeenBy($viewer, $at));
    }

    /**
     * The days of the bounds of an entry, for the layout.
     *
     * @internal
     *
     * @throws UnknownEntry when the timeline holds no entry of that identifier
     */
    public function extentOf(string $id): Extent
    {
        return $this->extent($id);
    }

    /**
     * @param array<Extent> $extents
     *
     * @return list<Extent>
     */
    private function sorted(array $extents): array
    {
        usort($extents, static fn (Extent $a, Extent $b): int => $a->order <=> $b->order);

        return $extents;
    }

    /**
     * The entries whose extent passes the test, in the order of the world.
     *
     * @param callable(Extent): bool $test
     *
     * @return list<Entry>
     */
    private function sortedWhere(callable $test): array
    {
        return $this->entriesOf($this->sorted(array_filter($this->extents, $test)));
    }

    /**
     * @param list<Extent> $extents
     *
     * @return list<Entry>
     */
    private function entriesOf(array $extents): array
    {
        return array_map(static fn (Extent $extent): Entry => $extent->entry, $extents);
    }

    private function extent(string $id): Extent
    {
        return $this->extents[$id] ?? throw UnknownEntry::named($id);
    }

    private function own(Day $day): Day
    {
        if ($day->calendar !== $this->calendar->id) {
            throw InvalidLarpTimeline::because(\sprintf('The timeline is dated in the calendar "%s"; a day of "%s" is not one of its days.', $this->calendar->id, $day->calendar));
        }

        return $day;
    }
}
