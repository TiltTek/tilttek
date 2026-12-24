<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\Island;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\OffsetLayout;
use Tilttek\Hexcrawl\Island\CoastSide;
use Tilttek\Hexcrawl\Island\Island;
use Tilttek\Hexcrawl\Island\Islands;
use Tilttek\Hexcrawl\Island\Outline;
use Tilttek\Hexcrawl\Island\Regions;
use Tilttek\Hexcrawl\Relief\HeightMap;
use Tilttek\Hexcrawl\Relief\Shoreline;

#[CoversClass(Islands::class)]
#[CoversClass(Island::class)]
#[CoversClass(Outline::class)]
#[CoversClass(CoastSide::class)]
#[CoversClass(Regions::class)]
final class IslandsTest extends TestCase
{
    /** Six hexagons around a lake, joined by the two of 50 metres. */
    private const array ATOLL = [
        [0, 0, 0, 0, 0, 0, 0],
        [0, 100, 100, 0, 0, 0, 0],
        [0, 50, 0, 50, 0, 0, 0],
        [0, 100, 100, 0, 0, 0, 0],
        [0, 0, 0, 0, 0, 0, 0],
    ];

    public function testALakeHasItsOwnShoreInsideTheCoast(): void
    {
        $islands = $this->islands(self::ATOLL, 40);

        self::assertCount(1, $islands);
        self::assertCount(6, $islands[0]->hexes);
        self::assertSame([18], $this->lengths($islands[0]->outlines()));
        self::assertSame([6], $this->lengths($islands[0]->lakes()));
        self::assertSame(1, $islands[0]->room);

        $shore = $islands[0]->lakes()[0]->sides[0];
        self::assertSame(['1,1', 5], [$shore->hex->key(), $shore->direction], 'from the first hexagon of the island on the lake');
    }

    public function testARisingSeaCutsTheIslandInTwo(): void
    {
        $islands = $this->islands(self::ATOLL, 50);

        self::assertCount(2, $islands);
        foreach ($islands as $island) {
            self::assertCount(2, $island->hexes);
            self::assertSame([10], $this->lengths($island->outlines()));
            self::assertSame([], $island->lakes());
        }
    }

    public function testTheCoastIsWalkedSideAfterSide(): void
    {
        $sides = $this->islands([[1, 1]], 0)[0]->outlines()[0]->sides;

        self::assertSame(
            ['0,0 1', '0,0 2', '0,0 3', '0,0 4', '0,0 5', '1,0 4', '1,0 5', '1,0 0', '1,0 1', '1,0 2'],
            array_map(static fn (CoastSide $side): string => $side->hex->key().' '.$side->direction, $sides),
        );
        self::assertSame([0, 1, 2, 3, 4, 5], array_map(static fn (CoastSide $side): int => $side->direction, $this->islands([[1]], 0)[0]->outlines()[0]->sides));
    }

    public function testTwoLandsAcrossACornerAreOneIslandWhenAsked(): void
    {
        $rows = [[10, 0], [0, 10]];

        self::assertCount(2, $this->islands($rows, 0));
        $joined = $this->islands($rows, 0, true);
        self::assertCount(1, $joined);
        self::assertSame([6, 6], $this->lengths($joined[0]->outlines()), 'one coast for each part');
        self::assertCount(1, $this->islands([[10, 10]], 0, true), 'neighbours are joined either way');
        self::assertCount(1, $this->islands([[10], [10]], 0, true));
        self::assertCount(2, Islands::of(Shoreline::atLevel(HeightMap::fromRows(OffsetLayout::OddRows, $rows), 0)), 'they are two unless asked');
        self::assertCount(2, Regions::of([new Axial(0, 0), new Axial(1, 1)]));
    }

    public function testTheNameOfACrescentIsOnTheLand(): void
    {
        // Wide at the bottom, open to the east: the middle of its rectangle is in the bay.
        $crescent = $this->islands([
            [1, 1, 1, 1, 1, 0],
            [1, 0, 0, 0, 0, 0],
            [1, 0, 0, 0, 0, 0],
            [1, 1, 1, 1, 1, 0],
            [1, 1, 1, 1, 1, 0],
            [1, 1, 1, 1, 1, 0],
        ], 0)[0];

        self::assertSame(['-1,4', 2], [$crescent->anchor->key(), $crescent->room]);
        self::assertSame([], $crescent->lakes());
    }

    public function testTheRoomIsTheStepsToTheCoast(): void
    {
        $island = new Island(Regions::of(new Axial(4, 0)->area(3))[0]);

        self::assertSame(['4,0', 4], [$island->anchor->key(), $island->room]);
        self::assertSame(['0,0', 1], [new Island([new Axial(0, 0)])->anchor->key(), new Island([new Axial(0, 0)])->room]);
    }

    public function testTwoLakesABayAndAnIslandInALake(): void
    {
        $islands = $this->islands([
            [1, 1, 0, 1, 1, 1, 1, 1],
            [1, 0, 1, 1, 0, 0, 0, 1],
            [1, 1, 1, 1, 0, 1, 0, 1],
            [1, 0, 1, 1, 0, 0, 0, 1],
            [1, 1, 1, 1, 1, 1, 1, 1],
        ], 0);

        self::assertCount(2, $islands);
        self::assertCount(1, $islands[0]->outlines());
        self::assertCount(2, $islands[0]->lakes());
        self::assertCount(1, $islands[1]->hexes);
        self::assertSame([], $islands[1]->lakes());
    }

    public function testAMapOfSeaHasNoIslandAndAMapOfLandOne(): void
    {
        self::assertSame([], $this->islands([[1, 1]], 1));
        self::assertCount(1, $this->islands([[1, 1], [1, 1]], 0));
    }

    public function testTheHexagonsOfEachRegionKeepTheOrderOfTheList(): void
    {
        $regions = Regions::of([new Axial(2, 0), new Axial(9, 0), new Axial(0, 0), new Axial(8, 0), new Axial(1, 0)]);

        self::assertSame([['2,0', '0,0', '1,0'], ['9,0', '8,0']], array_map(
            static fn (array $region): array => array_map(static fn (Axial $hex): string => $hex->key(), $region),
            $regions,
        ));
    }

    /**
     * @param list<list<int>> $rows
     *
     * @return list<Island>
     */
    private function islands(array $rows, int $seaLevel, bool $acrossCorners = false): array
    {
        return Islands::of(Shoreline::atLevel(HeightMap::fromRows(OffsetLayout::OddRows, $rows), $seaLevel), $acrossCorners);
    }

    /**
     * @param list<Outline> $outlines
     *
     * @return list<int>
     */
    private function lengths(array $outlines): array
    {
        return array_map(static fn (Outline $outline): int => \count($outline->sides), $outlines);
    }
}
