<?php

declare(strict_types=1);

namespace Tilttek\Travel\Tests\Unit\Map;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tilttek\Travel\Exception\InvalidTravel;
use Tilttek\Travel\Leg;
use Tilttek\Travel\Map\Detour;
use Tilttek\Travel\Map\MapPoint;
use Tilttek\Travel\Map\Track;

#[CoversClass(MapPoint::class)]
#[CoversClass(Track::class)]
#[CoversClass(Detour::class)]
final class TrackTest extends TestCase
{
    public function testAPointStaysWithinTheWorld(): void
    {
        $corner = new MapPoint(-40_000_000, 40_000_000);

        self::assertSame(-40_000_000, $corner->east);
        self::assertSame(40_000_000, $corner->north);
        self::assertSame(113_137_085, $corner->metresTo(new MapPoint(40_000_000, -40_000_000)));
        self::assertSame(5, new MapPoint(1, 2)->metresTo(new MapPoint(-2, 6)));
        self::assertSame(1, new MapPoint(0, 0)->metresTo(new MapPoint(1, 1)));
        self::assertSame(3, new MapPoint(0, 0)->metresTo(new MapPoint(2, 2)));
        self::assertTrue(new MapPoint(1, 2)->equals(new MapPoint(1, 2)));
        self::assertFalse(new MapPoint(1, 2)->equals(new MapPoint(1, 3)));
        self::assertFalse(new MapPoint(1, 2)->equals(new MapPoint(2, 2)));
    }

    #[TestWith([40_000_001, 0, 'The metres east of a point is -40000000 to 40000000, not 40000001.'])]
    #[TestWith([-40_000_001, 0, 'The metres east of a point is -40000000 to 40000000, not -40000001.'])]
    #[TestWith([0, 40_000_001, 'The metres north of a point is -40000000 to 40000000, not 40000001.'])]
    #[TestWith([0, -40_000_001, 'The metres north of a point is -40000000 to 40000000, not -40000001.'])]
    public function testAPointOffTheWorldIsRefused(int $east, int $north, string $message): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIs($message);

        new MapPoint($east, $north);
    }

    public function testASpringOffTheTrailAddsTheWayThereAndBack(): void
    {
        $detour = Track::through(new MapPoint(0, 0), new MapPoint(3_000, 0), new MapPoint(10_000, 0))->detourTo(new MapPoint(4_000, 300));

        self::assertSame(4_000, $detour->position);
        self::assertTrue($detour->leavesAt->equals(new MapPoint(4_000, 0)));
        self::assertSame(300, $detour->away);
        self::assertSame(600, $detour->metres);
    }

    #[TestWith([2_000, 0, 2_000])]
    #[TestWith([3_000, 0, 3_000])]
    #[TestWith([3_000, 1_500, 4_500])]
    public function testASpringOnTheTrailAddsNothing(int $east, int $north, int $position): void
    {
        $detour = $this->bend()->detourTo(new MapPoint($east, $north));

        self::assertSame($position, $detour->position);
        self::assertSame(0, $detour->metres);
    }

    /**
     * The spring, then where the trail is left: the position, the point and the way there.
     */
    #[TestWith([-300, -400, 0, 0, 0, 500])]
    #[TestWith([3_300, 4_400, 7_000, 3_000, 4_000, 500])]
    #[TestWith([3_300, -400, 3_000, 3_000, 0, 500])]
    #[TestWith([3_700, 1_000, 4_000, 3_000, 1_000, 700])]
    #[TestWith([1_000, -200, 1_000, 1_000, 0, 200])]
    public function testTheTrailIsLeftAtItsNearestSpot(int $east, int $north, int $position, int $leavesEast, int $leavesNorth, int $away): void
    {
        self::assertEquals(new Detour($position, new MapPoint($leavesEast, $leavesNorth), $away), $this->bend()->detourTo(new MapPoint($east, $north)));
    }

    public function testASlantingTrailIsLeftAtRightAngles(): void
    {
        // On the line of slope 3/4 from (100, 200), 1 000 m along, then 500 m at right angles.
        $track = Track::through(new MapPoint(100, 200), new MapPoint(1_700, 1_400));

        self::assertSame(2_000, $track->metres);
        self::assertEquals(new Detour(1_000, new MapPoint(900, 800), 500), $track->detourTo(new MapPoint(600, 1_200)));
        self::assertEquals(new Detour(1_000, new MapPoint(900, 800), 500), $track->detourTo(new MapPoint(1_200, 400)));
    }

    public function testTheSpotIsRoundedToTheNearestMetre(): void
    {
        $track = Track::through(new MapPoint(0, 0), new MapPoint(100, 50));

        self::assertSame(112, $track->metres);
        // 36.7 m along at (32.8, 16.4), 10.7 m away; then 37.2 m along at (33.2, 16.6), 7.2 m away.
        self::assertEquals(new Detour(37, new MapPoint(33, 16), 11), $track->detourTo(new MapPoint(28, 26)));
        self::assertEquals(new Detour(37, new MapPoint(33, 17), 7), $track->detourTo(new MapPoint(30, 23)));
    }

    public function testTheFirstSpotReachedWinsATie(): void
    {
        $track = Track::through(new MapPoint(0, 0), new MapPoint(1_000, 0), new MapPoint(1_000, 400), new MapPoint(0, 400));

        self::assertEquals(new Detour(500, new MapPoint(500, 0), 200), $track->detourTo(new MapPoint(500, 200)));
        self::assertEquals(new Detour(1_900, new MapPoint(500, 400), 199), $track->detourTo(new MapPoint(500, 201)));
    }

    public function testPositionsAreThoseOfItsRoute(): void
    {
        $route = $this->bend()->route('trail');

        self::assertSame(7_000, $this->bend()->metres);
        self::assertSame(7_000, $route->metres);
        self::assertEquals([new Leg('trail', 3_000), new Leg('trail', 4_000)], $route->legs);
    }

    public function testATrackHoldsAsManyLinesAsARouteLegs(): void
    {
        $points = array_map(static fn (int $east): MapPoint => new MapPoint($east, 0), range(0, 1_000));
        $track = new Track(['a' => new MapPoint(-1, 0), ...\array_slice($points, 0, 1_000)]);

        self::assertCount(1_000, $track->route('trail')->legs);
        self::assertSame(range(0, 1_000), array_keys($track->points));

        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIs('A track has 2 to 1001 points, not 1002.');

        new Track([new MapPoint(-1, 0), ...$points]);
    }

    public function testASinglePointIsNoTrack(): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIs('A track has 2 to 1001 points, not 1.');

        Track::through(new MapPoint(0, 0));
    }

    public function testATrackMovesFromPointToPoint(): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIs('A track never stays on the same point.');

        Track::through(new MapPoint(0, 0), new MapPoint(1, 0), new MapPoint(1, 0));
    }

    /**
     * East for 3 km, then north for 4 km.
     */
    private function bend(): Track
    {
        return Track::through(new MapPoint(0, 0), new MapPoint(3_000, 0), new MapPoint(3_000, 4_000));
    }
}
