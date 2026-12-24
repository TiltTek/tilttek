<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\Relief;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\Offset;
use Tilttek\Grid\Hex\OffsetLayout;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Relief\HeightMap;

#[CoversClass(HeightMap::class)]
final class HeightMapTest extends TestCase
{
    public function testTheRowsOfThePrintedMapGiveTheAltitudes(): void
    {
        $map = HeightMap::fromRows(OffsetLayout::OddRows, [[1, 2, 3], [4, 5, 6]]);

        self::assertSame([OffsetLayout::OddRows, 3, 2], [$map->layout, $map->columns, $map->rows]);
        self::assertSame([1, 2, 3, 4, 5, 6], $map->altitudes());
        self::assertEquals([new Axial(0, 0), new Axial(1, 0), new Axial(2, 0), new Axial(0, 1), new Axial(1, 1), new Axial(2, 1)], $map->hexes());
        self::assertSame(6, $map->altitudeAt(new Offset(2, 1)->toAxial(OffsetLayout::OddRows)));
        self::assertTrue($map->contains(new Axial(0, 1)));
        self::assertFalse($map->contains(new Axial(-1, 0)));
    }

    public function testAHexagonOnTheSideHasFewerNeighbours(): void
    {
        $map = HeightMap::fromRows(OffsetLayout::OddRows, array_fill(0, 3, [0, 0, 0]));

        self::assertEquals([new Axial(1, 0), new Axial(0, 1)], $map->neighborsOf(new Axial(0, 0)));
        self::assertCount(6, $map->neighborsOf(new Offset(1, 1)->toAxial(OffsetLayout::OddRows)));
    }

    public function testAHexagonOutsideTheMapHasNoAltitude(): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('The hexagon 3,0 is outside the map.');

        HeightMap::fromRows(OffsetLayout::OddRows, [[1, 2, 3]])->altitudeAt(new Axial(3, 0));
    }

    public function testRowsOfUnequalLengthAreRefused(): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('Row 1 has 2 hexagons, the first row 3.');

        HeightMap::fromRows(OffsetLayout::OddRows, [[1, 2, 3], [4, 5]]);
    }

    public function testAMapHasAtLeastOneRow(): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('The rows of a map must be from 1 to 512, 0 given.');

        HeightMap::fromRows(OffsetLayout::OddRows, []);
    }

    public function testARowHasAtLeastOneHexagon(): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('The columns of a map must be from 1 to 512, 0 given.');

        HeightMap::fromRows(OffsetLayout::OddRows, [[]]);
    }

    public function testAnAltitudeIsAtMostAMillionMetresFromZero(): void
    {
        self::assertSame([-1_000_000, 1_000_000], HeightMap::fromRows(OffsetLayout::OddRows, [[-1_000_000, 1_000_000]])->altitudes());

        foreach ([-1_000_001, 1_000_001] as $altitude) {
            try {
                HeightMap::fromRows(OffsetLayout::OddRows, [[0], [$altitude]]);
                self::fail(\sprintf('The altitude %d is accepted.', $altitude));
            } catch (InvalidMap $exception) {
                self::assertSame(\sprintf('An altitude of a map must be from -1000000 to 1000000, %d given.', $altitude), $exception->getMessage());
            }
        }
    }

    public function testAMapHasAtMost512Columns(): void
    {
        self::assertSame(512, HeightMap::fromRows(OffsetLayout::OddRows, [array_fill(0, 512, 0)])->columns);

        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('The columns of a map must be from 1 to 512, 513 given.');

        HeightMap::fromRows(OffsetLayout::OddRows, [array_fill(0, 513, 0)]);
    }

    public function testAMapHasAtMost512Rows(): void
    {
        self::assertSame(512, HeightMap::fromRows(OffsetLayout::OddRows, array_fill(0, 512, [0]))->rows);

        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('The rows of a map must be from 1 to 512, 513 given.');

        HeightMap::fromRows(OffsetLayout::OddRows, array_fill(0, 513, [0]));
    }
}
