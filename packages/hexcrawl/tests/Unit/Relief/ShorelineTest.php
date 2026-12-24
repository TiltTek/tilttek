<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\Relief;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\OffsetLayout;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Relief\HeightMap;
use Tilttek\Hexcrawl\Relief\Shoreline;

#[CoversClass(Shoreline::class)]
final class ShorelineTest extends TestCase
{
    public function testTheSameReliefGivesAnArchipelagoOrAContinent(): void
    {
        $map = HeightMap::fromRows(OffsetLayout::OddRows, [[10, 20, 30, 40, 50], [60, 70, 80, 90, 100]]);

        $archipelago = Shoreline::forLandShare($map, 30);
        $continent = Shoreline::forLandShare($map, 70);

        self::assertSame([79, 30], [$archipelago->seaLevel, $archipelago->landShare()]);
        self::assertSame([39, 70], [$continent->seaLevel, $continent->landShare()]);
        self::assertEquals([new Axial(2, 1), new Axial(3, 1), new Axial(4, 1)], $archipelago->land());
        self::assertSame($map, $continent->map);
    }

    public function testNoLandAndAllLand(): void
    {
        $map = HeightMap::fromRows(OffsetLayout::OddRows, [[10, 20, 20, 40]]);

        self::assertSame([40, 0], [Shoreline::forLandShare($map, 0)->seaLevel, Shoreline::forLandShare($map, 0)->landShare()]);
        self::assertSame([9, 100], [Shoreline::forLandShare($map, 100)->seaLevel, Shoreline::forLandShare($map, 100)->landShare()]);
    }

    public function testHexagonsOfOneAltitudeAreAllLandOrAllSea(): void
    {
        $map = HeightMap::fromRows(OffsetLayout::OddRows, [[10, 20, 20, 20, 50]]);

        self::assertSame(80, Shoreline::forLandShare($map, 60)->landShare(), '3 of 5 asked, 4 of 5 nearer than 1 of 5');
        self::assertSame(20, Shoreline::forLandShare($map, 40)->landShare(), '2 of 5 asked: 1 is nearer than 4');
        self::assertSame(83, Shoreline::forLandShare(HeightMap::fromRows(OffsetLayout::OddRows, [[10, 20, 20, 20, 20, 50]]), 50)->landShare(), '3 of 6 asked: 5 is nearer than 1');
        self::assertSame(19, Shoreline::forLandShare(HeightMap::fromRows(OffsetLayout::OddRows, [[10, 20, 20, 50]]), 50)->seaLevel, '2 of 4 asked: 1 and 3 are as near, the land wins');
    }

    public function testTheNearerShareWinsOnEitherSide(): void
    {
        $map = HeightMap::fromRows(OffsetLayout::OddRows, [[10, 20, 30, 30, 40, 50, 60, 70, 80, 90]]);

        self::assertSame(29, Shoreline::forLandShare($map, 70)->seaLevel, '7 of 10 asked: 6 and 8 are as near, the two 30 join the land');
        self::assertSame(39, Shoreline::forLandShare($map, 60)->seaLevel, 'exactly 6 of 10: the land starts at 40');
        self::assertSame(19, Shoreline::forLandShare($map, 85)->seaLevel, 'half a hexagon rounds up to 9 of 10');
    }

    public function testTheAltitudesAreSortedWhateverTheirPlaceOnTheMap(): void
    {
        $map = HeightMap::fromRows(OffsetLayout::OddRows, [[90, 10, 70], [30, 50, 20]]);

        self::assertSame(49, Shoreline::forLandShare($map, 50)->seaLevel);
    }

    public function testASmallShareOfAFewHexagonsRoundsToTheNearestHexagon(): void
    {
        $map = HeightMap::fromRows(OffsetLayout::OddRows, [[10, 20, 30, 40, 50, 60, 70]]);

        self::assertSame(0, Shoreline::forLandShare($map, 7)->landShare(), '7 % of 7 hexagons is 0.49 of a hexagon');
        self::assertSame(14, Shoreline::forLandShare($map, 8)->landShare(), '8 % of 7 hexagons is 0.56 of a hexagon');
    }

    public function testALevelIsSetByHand(): void
    {
        $map = HeightMap::fromRows(OffsetLayout::OddRows, [[10, 20]]);
        $shoreline = Shoreline::atLevel($map, 10);

        self::assertFalse($shoreline->isLand(new Axial(0, 0)), 'a hexagon at the sea level is under it');
        self::assertTrue($shoreline->isLand(new Axial(1, 0)));
        self::assertSame(50, $shoreline->landShare());
        self::assertSame(33, Shoreline::atLevel(HeightMap::fromRows(OffsetLayout::OddRows, [[1, 2, 3]]), 2)->landShare(), 'rounded down');
    }

    public function testAShareIsAPercentage(): void
    {
        $map = HeightMap::fromRows(OffsetLayout::OddRows, [[10]]);
        self::assertSame(100, Shoreline::forLandShare($map, 100)->landShare());

        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('A share of land is 0 to 100 percent, 101 given.');

        Shoreline::forLandShare($map, 101);
    }

    public function testAShareIsNeverNegative(): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('A share of land is 0 to 100 percent, -1 given.');

        Shoreline::forLandShare(HeightMap::fromRows(OffsetLayout::OddRows, [[10]]), -1);
    }
}
