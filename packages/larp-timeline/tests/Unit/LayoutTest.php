<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\FantasyCalendar\Day;
use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;
use Tilttek\LarpTimeline\Layout;
use Tilttek\LarpTimeline\Placement;
use Tilttek\LarpTimeline\Tests\Unit\Fixture\World;
use Tilttek\LarpTimeline\Timeline;

#[CoversClass(Layout::class)]
#[CoversClass(Placement::class)]
final class LayoutTest extends TestCase
{
    public function testEachEntryTakesTheLowestFreeRow(): void
    {
        $calendar = World::calendar();
        $timeline = Timeline::of(
            $calendar,
            TimelineTest::period('a', '1420-01-01', '1420-01-10'),
            TimelineTest::period('b', '1420-01-05', '1420-01-20'),
            TimelineTest::period('c', '1420-01-11', '1420-01-12'),
            TimelineTest::period('d', '1420-01-10', '1420-01-10'),
            TimelineTest::period('e', '1420-01-21', '1420-01-25'),
        );

        $layout = Layout::of($timeline, $calendar->day(1420, 1, 1), $calendar->day(1420, 1, 30));

        self::assertSame(['a' => 0, 'b' => 1, 'd' => 2, 'c' => 0, 'e' => 0], $this->rows($layout));
        self::assertSame(3, $layout->rows);
    }

    public function testTheFreedRowsAreTakenLowestFirst(): void
    {
        $calendar = World::calendar();
        $timeline = Timeline::of(
            $calendar,
            TimelineTest::period('a', '1420-01-01', '1420-01-02'),
            TimelineTest::period('b', '1420-01-01', '1420-01-05'),
            TimelineTest::period('c', '1420-01-01', '1420-01-03'),
            TimelineTest::period('d', '1420-01-06', '1420-01-07'),
            TimelineTest::period('e', '1420-01-06', '1420-01-07'),
        );

        $layout = Layout::of($timeline, $calendar->day(1420, 1, 1), $calendar->day(1420, 1, 30));

        self::assertSame(['a' => 0, 'c' => 1, 'b' => 2, 'd' => 0, 'e' => 1], $this->rows($layout));
        self::assertSame(3, $layout->rows);
    }

    public function testAnEntryIsCutAtTheWindowAndItsEdgesSaySo(): void
    {
        $calendar = World::calendar();
        $from = $calendar->day(1420, 1, 1);
        $to = $calendar->day(1420, 5, 30);
        $timeline = Timeline::of(
            $calendar,
            TimelineTest::period('truce', '1400-01-01', '..'),
            TimelineTest::period('reign', '', '1420-02-01'),
            TimelineTest::period('war', '1420-01~', '1420-04?'),
            TimelineTest::period('ages', '..', '1420-01-15'),
            TimelineTest::period('lost', '1420-02-01', ''),
            TimelineTest::period('exact', '1420-01-01', '1420-05-30'),
        );

        $placements = [];

        foreach (Layout::of($timeline, $from, $to)->placements as $placement) {
            $placements[$placement->entry->id] = [
                $placement->first->number - $from->number,
                $placement->last->number - $from->number,
                $placement->continuesBefore,
                $placement->continuesAfter,
                $placement->blurredStart,
                $placement->blurredEnd,
            ];
            self::assertSame('reckoning', $placement->first->calendar);
            self::assertSame('reckoning', $placement->last->calendar);
        }

        $days = $to->number - $from->number;

        self::assertSame([0, $days, true, true, false, false], $placements['truce']);
        self::assertSame([0, 30, true, false, true, false], $placements['reign']);
        self::assertSame([0, 90, false, false, true, true], $placements['war']);
        self::assertSame([0, 14, true, false, false, false], $placements['ages']);
        self::assertSame([30, $days, false, true, false, true], $placements['lost']);
        self::assertSame([0, $days, false, false, false, false], $placements['exact']);
    }

    public function testTheEntriesArePlacedByTheirDaysInTheWindowNotByTheOrderOfTheWorld(): void
    {
        $calendar = World::calendar();
        $timeline = Timeline::of(
            $calendar,
            TimelineTest::period('known', '1420-01-10', '1420-01-12'),
            TimelineTest::period('ages', '..', '1420-01-05'),
            TimelineTest::period('reign', '', '1420-01-03'),
            TimelineTest::period('lost', '', '1420-01-20'),
        );

        // The order of the world: ages (open start), reign (ends on the 3rd), known, lost (ends on the 20th); within
        // the window, reign, ages and lost all start on its first day, and end on the 3rd, the 5th and the 20th.
        self::assertSame(['ages', 'reign', 'known', 'lost'], TimelineTest::ids($timeline->entries()));
        $layout = Layout::of($timeline, $calendar->day(1420, 1, 1), $calendar->day(1420, 1, 30));

        self::assertSame(['reign' => 0, 'ages' => 1, 'lost' => 2, 'known' => 0], $this->rows($layout));
        self::assertSame(['reign', 'ages', 'lost', 'known'], array_keys($this->rows($layout)));
    }

    public function testOnlyTheEntriesOfTheWindowArePlaced(): void
    {
        $calendar = World::calendar();
        $timeline = Timeline::of(
            $calendar,
            TimelineTest::period('before', '1300', '1301'),
            TimelineTest::period('inside', '1420', '1420'),
        );

        $layout = Layout::of($timeline, $calendar->day(1420, 1, 1), $calendar->day(1420, 5, 30));

        self::assertSame(['inside' => 0], $this->rows($layout));
        self::assertSame(0, Layout::of(Timeline::of($calendar), $calendar->day(1420, 1, 1), $calendar->day(1420, 1, 1))->rows);
    }

    public function testAWindowOfAnotherCalendarIsRefused(): void
    {
        $this->expectException(InvalidLarpTimeline::class);

        Layout::of(Timeline::of(World::calendar()), new Day('sparse', 0), new Day('sparse', 1));
    }

    public function testTwoEntriesOnOneRowNeverShareADay(): void
    {
        $calendar = World::calendar();
        $entries = [];

        for ($i = 0; $i < 300; ++$i) {
            $start = 1 + ($i * 7) % 29;
            $end = min(30, $start + ($i * 13) % 11);
            $entries[] = TimelineTest::period('e'.$i, \sprintf('1420-01-%02d', $start), \sprintf('1420-01-%02d', $end));
        }

        $layout = Layout::of(Timeline::of($calendar, ...$entries), $calendar->day(1420, 1, 1), $calendar->day(1420, 1, 30));
        $taken = [];

        foreach ($layout->placements as $placement) {
            for ($day = $placement->first->number; $day <= $placement->last->number; ++$day) {
                self::assertArrayNotHasKey($placement->row.':'.$day, $taken);
                $taken[$placement->row.':'.$day] = true;
            }
        }

        self::assertCount(300, $layout->placements);
        // The fewest rows: as many as the entries on the busiest day.
        $busiest = 0;

        for ($day = 0; $day < 30; ++$day) {
            $busiest = max($busiest, \count(array_filter($layout->placements, static fn (Placement $placement): bool => $placement->first->number - $calendar->day(1420, 1, 1)->number <= $day && $placement->last->number - $calendar->day(1420, 1, 1)->number >= $day)));
        }

        self::assertSame($busiest, $layout->rows);
    }

    /**
     * @return array<string, int>
     */
    private function rows(Layout $layout): array
    {
        $rows = [];

        foreach ($layout->placements as $placement) {
            $rows[$placement->entry->id] = $placement->row;
        }

        return $rows;
    }
}
