<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline;

use SplMinHeap;
use Tilttek\FantasyCalendar\Day;
use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;

/**
 * The entries of a window of days laid out in rows for a frieze: each entry takes the lowest row free on its first
 * day, so that two entries on one row never share a day. Two heaps — the rows busy by their last day, the rows free —
 * keep it to O(n log n).
 */
final readonly class Layout
{
    /**
     * @param list<Placement> $placements by first day, then last day, then the order of the world
     * @param int             $rows       the number of rows used
     */
    private function __construct(public array $placements, public int $rows)
    {
    }

    /**
     * @throws InvalidLarpTimeline when a day belongs to another calendar, or the window ends before it starts
     */
    public static function of(Timeline $timeline, Day $from, Day $to): self
    {
        $first = $from->number;
        $last = $to->number;
        $candidates = [];

        foreach ($timeline->between($from, $to) as $entry) {
            $extent = $timeline->extentOf($entry->id);
            $candidates[] = [max($first, $extent->from()), min($last, $extent->to()), $extent];
        }

        // A stable sort: two entries on the same days keep the order of the world.
        usort($candidates, static fn (array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

        /** @var SplMinHeap<array{int, int}> $busy the last day and the row of each entry placed */
        $busy = new SplMinHeap();
        /** @var SplMinHeap<int> $free */
        $free = new SplMinHeap();
        $rows = 0;
        $placements = [];

        foreach ($candidates as [$start, $end, $extent]) {
            while (!$busy->isEmpty() && $busy->top()[0] < $start) {
                $free->insert($busy->extract()[1]);
            }

            $row = $free->isEmpty() ? $rows++ : $free->extract();
            $busy->insert([$end, $row]);
            $entry = $extent->entry;
            $placements[] = new Placement(
                $entry,
                $row,
                new Day($from->calendar, $start),
                new Day($from->calendar, $end),
                $extent->from() < $first,
                $extent->to() > $last,
                $extent->blurredStart || BoundKind::Unknown === $entry->start->kind,
                $extent->blurredEnd || BoundKind::Unknown === $entry->end->kind,
            );
        }

        return new self($placements, $rows);
    }
}
