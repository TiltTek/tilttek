<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\River;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\OffsetLayout;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Relief\HeightMap;
use Tilttek\Hexcrawl\Relief\Shoreline;
use Tilttek\Hexcrawl\River\River;
use Tilttek\Hexcrawl\River\RiverEnd;

#[CoversClass(River::class)]
#[CoversClass(RiverEnd::class)]
final class RiverTest extends TestCase
{
    public function testTheRiverFollowsTheLargestDropToTheSea(): void
    {
        // With odd rows pushed right, rows 0 and 1 start at q 0, row 2 at q -1. From 90, the 60 below is a larger
        // drop than the 88 beside.
        $map = HeightMap::fromRows(OffsetLayout::OddRows, [
            [100, 100, 100, 100, 100],
            [100, 100, 90, 88, 100],
            [100, 100, 100, 60, 0],
        ]);
        $river = River::from(Shoreline::atLevel($map, 0), new Axial(1, 1));

        self::assertEquals([new Axial(1, 1), new Axial(2, 1), new Axial(2, 2), new Axial(3, 2)], $river->hexes);
        self::assertSame(RiverEnd::Sea, $river->end);
    }

    public function testBetweenDropsAsLargeTheFirstDirectionWins(): void
    {
        // The neighbours of (1, 1) in direction 1, (2, 0), and in direction 4, (0, 2), are both at 50.
        $tie = HeightMap::fromRows(OffsetLayout::OddRows, [[100, 100, 50], [100, 100, 100], [100, 50, 100]]);
        $deeper = HeightMap::fromRows(OffsetLayout::OddRows, [[100, 100, 50], [100, 100, 100], [100, 49, 100]]);
        $hollow = HeightMap::fromRows(OffsetLayout::OddRows, [[100, 100, 100], [100, 40, 100], [100, 100, 100]]);

        self::assertEquals(new Axial(2, 0), River::steepestDescent(Shoreline::atLevel($tie, 0), new Axial(1, 1)));
        self::assertEquals(new Axial(0, 2), River::steepestDescent(Shoreline::atLevel($deeper, 0), new Axial(1, 1)));
        self::assertNull(River::steepestDescent(Shoreline::atLevel($hollow, 0), new Axial(1, 1)));
    }

    public function testARiverEndsInABasin(): void
    {
        $map = HeightMap::fromRows(OffsetLayout::OddRows, [
            [100, 100, 100, 100],
            [100, 90, 70, 100],
            [100, 100, 100, 100],
            [100, 100, 100, 100],
        ]);
        $river = River::from(Shoreline::atLevel($map, 0), new Axial(1, 1));

        self::assertEquals([new Axial(1, 1), new Axial(2, 1)], $river->hexes);
        self::assertSame(RiverEnd::Pit, $river->end);
    }

    public function testARiverSpreadsOnAFlat(): void
    {
        $map = HeightMap::fromRows(OffsetLayout::OddRows, [
            [100, 100, 100, 100],
            [100, 90, 70, 70],
            [100, 100, 100, 100],
            [100, 100, 100, 100],
        ]);
        $river = River::from(Shoreline::atLevel($map, 0), new Axial(1, 1));

        self::assertEquals([new Axial(1, 1), new Axial(2, 1)], $river->hexes);
        self::assertSame(RiverEnd::Flat, $river->end);
    }

    public function testARiverLeavesTheMapOnItsSide(): void
    {
        $map = HeightMap::fromRows(OffsetLayout::OddRows, [
            [100, 80, 100],
            [100, 90, 100],
            [100, 100, 100],
        ]);
        $river = River::from(Shoreline::atLevel($map, 0), new Axial(1, 1));

        self::assertEquals([new Axial(1, 1), new Axial(1, 0)], $river->hexes);
        self::assertSame(RiverEnd::Edge, $river->end);
    }

    public function testTheSourceIsAHexagonOfLand(): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('The source 0,0 is at or below the sea level.');

        River::from(Shoreline::atLevel(HeightMap::fromRows(OffsetLayout::OddRows, [[5, 9]]), 5), new Axial(0, 0));
    }

    public function testTheRiverKnowsItsHexagons(): void
    {
        $river = River::from(Shoreline::atLevel(HeightMap::fromRows(OffsetLayout::OddRows, [[9, 5, 1]]), 1), new Axial(0, 0));

        self::assertSame(RiverEnd::Sea, $river->end);
        self::assertTrue($river->contains(new Axial(1, 0)));
        self::assertTrue($river->contains(new Axial(2, 0)));
        self::assertFalse($river->contains(new Axial(0, 1)));
    }
}
