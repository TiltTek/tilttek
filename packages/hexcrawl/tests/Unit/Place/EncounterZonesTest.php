<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\Place;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\Orientation;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Place\EncounterZone;
use Tilttek\Hexcrawl\Place\EncounterZones;
use Tilttek\Hexcrawl\Place\MapScale;
use Tilttek\Hexcrawl\Plane;

#[CoversClass(EncounterZones::class)]
#[CoversClass(EncounterZone::class)]
#[CoversClass(Plane::class)]
final class EncounterZonesTest extends TestCase
{
    public function testTwoHerdsLeaveTheValleyFree(): void
    {
        $zones = $this->zones([[0, 0], [10, 0], [5, 5], [1, 0], [0, 1], [11, 0], [10, 1]], 2000);

        self::assertSame([['0,0', '1,0', '0,1'], ['10,0', '11,0', '10,1']], array_map($this->hexes(...), $zones->zones));
        self::assertSame([['0,0', '1,0', '0,1'], ['10,0', '11,0', '10,1']], array_map($this->tracks(...), $zones->zones));
        self::assertEquals([new Axial(5, 5)], $zones->alone);
    }

    public function testAZoneCoversTheHexagonsInsideAndOnTheSidesOfItsTriangles(): void
    {
        $whole = ['0,0', '1,0', '2,0', '3,0', '0,1', '1,1', '2,1', '0,2', '1,2', '0,3'];

        self::assertSame([$whole], array_map($this->hexes(...), $this->zones([[0, 0], [3, 0], [0, 3]], 3000)->zones));
        self::assertSame([$whole], array_map($this->hexes(...), $this->zones([[0, 3], [3, 0], [0, 0]], 3000)->zones), 'whichever way round');
        self::assertSame(
            [['1,-1', '0,0', '1,0', '-1,1', '0,1', '1,1']],
            array_map($this->hexes(...), $this->zones([[1, -1], [1, 1], [-1, 1]], 2000)->zones),
            'row by row on both sides of zero',
        );
    }

    public function testTheDistanceIsIncluded(): void
    {
        $tracks = [[0, 0], [3, 0], [0, 3]];

        self::assertCount(1, $this->zones($tracks, 3000)->zones);
        $apart = $this->zones($tracks, 2999);
        self::assertSame([], $apart->zones);
        self::assertCount(3, $apart->alone);
    }

    public function testEachSideOfATriangleIsWithinTheDistance(): void
    {
        // One side of √7 steps, the two others of 2 and √3, taken from each corner first.
        foreach ([[[0, 0], [2, 0], [1, 1]], [[2, 0], [0, 0], [3, -1]], [[0, 0], [3, -1], [2, 0]], [[3, -1], [2, 0], [0, 0]]] as $index => $tracks) {
            self::assertCount(0 === $index ? 1 : 0, $this->zones($tracks, 2000)->zones, (string) $index);
        }
    }

    public function testTwoTracksOrThreeInLineAreNoZone(): void
    {
        self::assertSame([], $this->zones([[0, 0], [1, 0]], 2000)->zones);
        self::assertSame([], $this->zones([[0, 0], [1, 0], [2, 0]], 2000)->zones);
        self::assertSame([], $this->zones([], 2000)->alone);
    }

    public function testTrianglesThatShareAHexagonAreOneZone(): void
    {
        $bowTie = $this->zones([[0, 0], [1, 0], [0, 1], [-1, 0], [0, -1]], 1000);
        self::assertSame([['0,-1', '-1,0', '0,0', '1,0', '0,1']], array_map($this->hexes(...), $bowTie->zones));

        // The two herds are read first, then the tracks between them that join them.
        $joined = $this->zones([[0, 0], [1, 0], [0, 1], [4, 0], [5, 0], [5, -1], [2, 0], [3, 0], [3, -1], [1, 1], [4, -1]], 1000);
        self::assertCount(1, $joined->zones);
        self::assertCount(11, $joined->zones[0]->tracks);
        self::assertSame([], $joined->alone);
    }

    public function testATrackGivenTwiceCountsOnce(): void
    {
        $zones = $this->zones([[0, 0], [0, 0], [1, 0], [7, 7], [7, 7]], 1000);

        self::assertSame([], $zones->zones);
        self::assertEquals([new Axial(0, 0), new Axial(1, 0), new Axial(7, 7)], $zones->alone);
    }

    public function testSixtyTracksAtMost(): void
    {
        $line = array_map(static fn (int $q): array => [$q, 0], range(1, 60));
        self::assertCount(60, $this->zones([...$line, [1, 0]], 1000)->alone);

        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('The tracks of a map must be from 0 to 60, 61 given.');

        $this->zones([...$line, [0, 0]], 1000);
    }

    public function testTheDistanceIsAtMostTenHexagons(): void
    {
        self::assertSame([], $this->zones([], 1)->zones);
        self::assertCount(66, $this->zones([[0, 0], [10, 0], [0, 10]], 10_000)->zones[0]->hexes);

        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('The distance between two tracks must be from 1 to 10000, 10001 given.');

        $this->zones([], 10_001);
    }

    public function testTheDistanceIsAMetreAtLeast(): void
    {
        $this->expectException(InvalidMap::class);

        $this->zones([], 0);
    }

    public function testATrackIsNearTheOrigin(): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('The q of a track');

        $this->zones([[1025, 0]], 1000);
    }

    /**
     * @param list<array{int, int}> $tracks
     */
    private function zones(array $tracks, int $metres): EncounterZones
    {
        return EncounterZones::from(
            array_map(static fn (array $track): Axial => new Axial(...$track), $tracks),
            $metres,
            new MapScale(Orientation::Pointy, 1000),
        );
    }

    /**
     * @return list<string>
     */
    private function hexes(EncounterZone $zone): array
    {
        return array_map(static fn (Axial $hex): string => $hex->key(), $zone->hexes);
    }

    /**
     * @return list<string>
     */
    private function tracks(EncounterZone $zone): array
    {
        return array_map(static fn (Axial $hex): string => $hex->key(), $zone->tracks);
    }
}
