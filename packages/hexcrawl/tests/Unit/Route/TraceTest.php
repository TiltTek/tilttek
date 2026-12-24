<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\Route;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Route\Trace;

#[CoversClass(Trace::class)]
final class TraceTest extends TestCase
{
    public function testAStraightTrackKeepsItsEnds(): void
    {
        $track = new Trace(array_map(static fn (int $q): Axial => new Axial($q, 0), range(0, 9)));

        self::assertSame([0, 9], $track->simplified(0));
        self::assertEquals([new Axial(0, 0), new Axial(9, 0)], $track->simplifiedHexes(0));
    }

    public function testTheFordStaysOnTheRegionalMap(): void
    {
        // 80 hexagons from a village to an abbey, wandering one hexagon off the straight line, with a ford at 37 that
        // the line nearly passes through.
        $hexes = [];
        for ($step = 0; $step < 80; ++$step) {
            $hexes[] = new Axial($step - intdiv($step % 4, 3), intdiv($step % 4, 3));
        }
        $track = new Trace($hexes);

        self::assertSame([0, 79], $track->simplified(10), 'a wander of a hexagon is a detail');
        self::assertSame([0, 37, 79], $track->simplified(10, [37]));
        self::assertSame([0, 37, 79], $track->simplified(1000, [37, 37, 0, 79]));
        self::assertCount(80, $track->hexes, 'the local map keeps the whole track');
        self::assertGreaterThan(3, \count($track->simplified(8)), 'a tolerance under the wander keeps the bends');
    }

    public function testTheFarthestHexagonStaysWhenItIsBeyondTheTolerance(): void
    {
        // The centre of (2, -1) lies √3 / 2 of a step, 8.66 tenths, off the line from (0, 0) to (4, 0).
        $bump = new Trace([new Axial(0, 0), new Axial(1, 0), new Axial(2, -1), new Axial(3, 0), new Axial(4, 0)]);

        self::assertSame([0, 2, 4], $bump->simplified(8));
        self::assertSame([0, 4], $bump->simplified(9));
    }

    public function testEachSideOfAKeptHexagonIsSimplifiedAgain(): void
    {
        // (2, -2) and (4, -2) lie as far off the line, √3 steps: the first stays, then each side is simplified again.
        $trace = new Trace([
            new Axial(0, 0), new Axial(2, -2), new Axial(4, -2), new Axial(6, 0), new Axial(7, -1), new Axial(8, 0), new Axial(10, 0),
        ]);

        self::assertSame([0, 1, 2, 3, 4, 5, 6], $trace->simplified(0));
        self::assertSame([0, 1, 2, 3, 4, 6], $trace->simplified(5));
        self::assertSame([0, 1, 6], $trace->simplified(17));
        self::assertSame([0, 6], $trace->simplified(18));
    }

    public function testAHexagonBeyondAnEndIsMeasuredFromThatEnd(): void
    {
        $beyondTheEnd = new Trace([new Axial(0, 0), new Axial(3, 0), new Axial(2, 0)]);
        $beforeTheStart = new Trace([new Axial(1, 0), new Axial(0, 0), new Axial(2, 0)]);
        $farBeyond = new Trace([new Axial(0, 0), new Axial(1, 0), new Axial(1, 2), new Axial(1, 0)]);

        self::assertSame([0, 1, 2], $beyondTheEnd->simplified(9), 'a step past the end, 10 tenths');
        self::assertSame([0, 2], $beyondTheEnd->simplified(10));
        self::assertSame([0, 1, 2], $beforeTheStart->simplified(9));
        self::assertSame([0, 2], $beforeTheStart->simplified(10));
        self::assertSame([0, 2, 3], $farBeyond->simplified(19), 'two steps past the end of a short segment');
        self::assertSame([0, 3], $farBeyond->simplified(20));
    }

    public function testALoopIsMeasuredFromItsStart(): void
    {
        $loop = new Trace([new Axial(0, 0), new Axial(1, 0), new Axial(1, 1), new Axial(0, 1), new Axial(0, 0)]);

        self::assertSame([0, 1, 2, 3, 4], $loop->simplified(0));
        self::assertSame([0, 2, 4], $loop->simplified(17), '(1, 1) lies √3 steps, 17.3 tenths, from the start');
        self::assertSame([0, 4], $loop->simplified(18));
        self::assertSame([0], new Trace([new Axial(5, 5)])->simplified(0));
    }

    public function testTheToleranceHasItsBounds(): void
    {
        $trace = new Trace([new Axial(0, 0)]);
        self::assertSame([0], $trace->simplified(1000));

        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('The tolerance of a simplification must be from 0 to 1000, 1001 given.');

        $trace->simplified(1001);
    }

    public function testANegativeToleranceIsRefused(): void
    {
        $this->expectException(InvalidMap::class);

        new Trace([new Axial(0, 0)])->simplified(-1);
    }

    public function testAWaypointIsAHexagonOfTheTrace(): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('A waypoint of a trace must be from 0 to 1, 2 given.');

        new Trace([new Axial(0, 0), new Axial(1, 0)])->simplified(0, [2]);
    }

    public function testANegativeWaypointIsRefused(): void
    {
        $this->expectException(InvalidMap::class);

        new Trace([new Axial(0, 0), new Axial(1, 0)])->simplified(0, [-1]);
    }

    public function testATraceHasAHexagon(): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('The hexagons of a trace must be from 1 to 10000, 0 given.');

        new Trace([]);
    }

    public function testATraceHasAtMostTenThousandHexagons(): void
    {
        $hexes = array_fill(0, 10_000, new Axial(0, 0));
        self::assertCount(10_000, new Trace($hexes)->hexes);

        $this->expectException(InvalidMap::class);

        new Trace([...$hexes, new Axial(0, 0)]);
    }

    public function testTheFarthestCornersStillCompareExactly(): void
    {
        $corners = new Trace([new Axial(-1024, 0), new Axial(1024, -1024), new Axial(0, 1024), new Axial(1024, 0)]);

        self::assertSame([0, 1, 2, 3], $corners->simplified(1000));
    }

    public function testAHexagonFartherThanTheBoundsIsRefused(): void
    {
        $cases = [
            'The q of a trace must be from -1024 to 1024, 1025 given.' => [1025, -1025],
            'The q of a trace must be from -1024 to 1024, -1025 given.' => [-1025, 0],
            'The r of a trace must be from -1024 to 1024, 1025 given.' => [0, 1025],
            'The r of a trace must be from -1024 to 1024, -1025 given.' => [1, -1025],
            'The s of a trace must be from -1024 to 1024, -1025 given.' => [512, 513],
            'The s of a trace must be from -1024 to 1024, 1025 given.' => [-512, -513],
        ];
        foreach ($cases as $message => [$q, $r]) {
            try {
                new Trace([new Axial($q, $r)]);
                self::fail(\sprintf('The hexagon %d,%d is accepted.', $q, $r));
            } catch (InvalidMap $exception) {
                self::assertSame($message, $exception->getMessage());
            }
        }
    }

    public function testAHexagonBeyondASlantedEndIsMeasuredFromThatEnd(): void
    {
        // (0, 3) lies a step past (0, 2), on the line from (0, 0).
        self::assertSame([0, 2, 3], new Trace([new Axial(0, 0), new Axial(0, 1), new Axial(0, 3), new Axial(0, 2)])->simplified(9));
        self::assertSame([0, 3], new Trace([new Axial(0, 0), new Axial(0, 1), new Axial(0, 3), new Axial(0, 2)])->simplified(10));
    }

    public function testAHexagonBesideASlantedSegmentIsMeasuredAcrossIt(): void
    {
        // (-1, 2) lies √3 / 2 of a step, 8.66 tenths, beside the segment from (0, 0) to (0, 2).
        self::assertSame([0, 1, 2], new Trace([new Axial(0, 0), new Axial(-1, 2), new Axial(0, 2)])->simplified(8));
        self::assertSame([0, 2], new Trace([new Axial(0, 0), new Axial(-1, 2), new Axial(0, 2)])->simplified(9));
    }

    public function testAHexagonOnTheLineBeyondALongSegmentIsMeasuredFromItsEnd(): void
    {
        self::assertSame([0, 1, 2], new Trace([new Axial(0, 0), new Axial(5, 0), new Axial(4, 0)])->simplified(9));
        self::assertSame([0, 2], new Trace([new Axial(0, 0), new Axial(5, 0), new Axial(4, 0)])->simplified(10));
    }
}
