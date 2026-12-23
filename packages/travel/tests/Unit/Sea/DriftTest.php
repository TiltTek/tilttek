<?php

declare(strict_types=1);

namespace Tilttek\Travel\Tests\Unit\Sea;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tilttek\Travel\Exception\InvalidTravel;
use Tilttek\Travel\Map\MapPoint;
use Tilttek\Travel\Sea\Current;
use Tilttek\Travel\Sea\Drift;
use Tilttek\Travel\Sea\DriftMark;

#[CoversClass(Current::class)]
#[CoversClass(Drift::class)]
#[CoversClass(DriftMark::class)]
final class DriftTest extends TestCase
{
    public function testEachWatchLeavesAMark(): void
    {
        $drift = $this->wreck();

        self::assertSame(600, $drift->startsAt);
        self::assertSame(780, $drift->endsAt);
        self::assertSame([0, 1], array_keys($drift->currents));
        self::assertEquals(
            [new DriftMark(720, new MapPoint(7_000, -500)), new DriftMark(780, new MapPoint(7_000, 1_500))],
            $drift->marks(),
        );
    }

    #[TestWith([600, 1_000, -500])]
    #[TestWith([601, 1_050, -500])]
    #[TestWith([660, 4_000, -500])]
    #[TestWith([720, 7_000, -500])]
    #[TestWith([750, 7_000, 500])]
    #[TestWith([780, 7_000, 1_500])]
    public function testTheGroupFindsItWhereItIsOnArrival(int $minute, int $east, int $north): void
    {
        self::assertEquals(new MapPoint($east, $north), $this->wreck()->at($minute));
    }

    #[TestWith([0, 0, 1_000])]
    #[TestWith([30, 500, 866])]
    #[TestWith([45, 707, 707])]
    #[TestWith([120, 866, -500])]
    #[TestWith([180, 0, -1_000])]
    #[TestWith([270, -1_000, 0])]
    #[TestWith([359, -17, 1_000])]
    public function testAHeadingTurnsClockwiseFromNorth(int $heading, int $east, int $north): void
    {
        self::assertEquals(new MapPoint($east, $north), new Drift(new MapPoint(0, 0), 0, [new Current($heading, 1_000, 60)])->at(60));
    }

    /**
     * Over a thousand kilometres, the sine in millionths shows each of its digits.
     */
    #[TestWith([1, 17_452, 999_848])]
    #[TestWith([3, 52_336, 998_630])]
    public function testAHeadingIsHeldOverALongDistance(int $heading, int $east, int $north): void
    {
        self::assertEquals(new MapPoint($east, $north), new Drift(new MapPoint(0, 0), 0, [new Current($heading, 100_000, 600)])->at(600));
    }

    /**
     * Thirty metres an hour carry the wreck half a metre in a minute.
     */
    #[TestWith([0, 0, 1])]
    #[TestWith([90, 1, 0])]
    #[TestWith([180, 0, -1])]
    #[TestWith([270, -1, 0])]
    public function testHalfAMetreIsRoundedAwayFromTheStart(int $heading, int $east, int $north): void
    {
        self::assertEquals(new MapPoint($east, $north), new Drift(new MapPoint(0, 0), 0, [new Current($heading, 30, 1)])->at(1));
    }

    public function testEveryCurrentCounts(): void
    {
        $drift = new Drift(new MapPoint(0, 0), 0, [new Current(45, 1_000, 60), new Current(45, 1_000, 60), new Current(0, 1_000, 60)]);

        self::assertEquals(new MapPoint(1_414, 2_414), $drift->at(180));
    }

    public function testRoundingDoesNotAddUpFromWatchToWatch(): void
    {
        $drift = new Drift(new MapPoint(0, 0), 0, array_fill(0, 100, new Current(90, 100, 1)));

        self::assertSame(167, $drift->at(100)->east);
        self::assertSame(2, $drift->at(1)->east);
        self::assertSame(3, $drift->at(2)->east);
    }

    public function testTheStrongestCurrentsAreCounted(): void
    {
        $current = new Current(359, 100_000, 10_080);
        $still = new Current(0, 0, 1);

        self::assertSame([359, 100_000, 10_080], [$current->heading, $current->metresPerHour, $current->minutes]);
        self::assertEquals(new MapPoint(3, 4), new Drift(new MapPoint(3, 4), 10 ** 15, ['slack' => $still])->marks()[0]->point);
        self::assertSame(16_800_000, new Drift(new MapPoint(0, 0), 0, [new Current(90, 100_000, 10_080)])->at(10_080)->east);
    }

    public function testAWreckOffTheWorldIsRefused(): void
    {
        $drift = new Drift(new MapPoint(40_000_000, 0), 0, [new Current(90, 1_000, 60)]);

        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIs('The metres east of a point is -40000000 to 40000000, not 40001000.');

        $drift->marks();
    }

    #[TestWith([599])]
    #[TestWith([781])]
    public function testNoCurrentIsKnownOutsideTheWatches(int $minute): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIs(\sprintf('The minute of a drift is 600 to 780, not %d.', $minute));

        $this->wreck()->at($minute);
    }

    #[TestWith([-1, 0, 1, 'The heading of a current is 0 to 359, not -1.'])]
    #[TestWith([360, 0, 1, 'The heading of a current is 0 to 359, not 360.'])]
    #[TestWith([0, -1, 1, 'The metres per hour of a current is 0 to 100000, not -1.'])]
    #[TestWith([0, 100_001, 1, 'The metres per hour of a current is 0 to 100000, not 100001.'])]
    #[TestWith([0, 0, 0, 'The minutes of a current is 1 to 10080, not 0.'])]
    #[TestWith([0, 0, 10_081, 'The minutes of a current is 1 to 10080, not 10081.'])]
    public function testACurrentOutOfBoundsIsRefused(int $heading, int $metresPerHour, int $minutes, string $message): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIs($message);

        new Current($heading, $metresPerHour, $minutes);
    }

    #[TestWith([-1, 1, 'The minute a drift starts at is 0 to 1000000000000000, not -1.'])]
    #[TestWith([10 ** 15 + 1, 1, 'The minute a drift starts at is 0 to 1000000000000000, not 1000000000000001.'])]
    #[TestWith([0, 0, 'A drift follows 1 to 100 currents, not 0.'])]
    #[TestWith([0, 101, 'A drift follows 1 to 100 currents, not 101.'])]
    public function testADriftOutOfBoundsIsRefused(int $startsAt, int $currents, string $message): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIs($message);

        new Drift(new MapPoint(0, 0), $startsAt, array_fill(0, $currents, new Current(0, 0, 1)));
    }

    /**
     * Two hours to the east at 3 km/h, then one to the north at 2 km/h.
     */
    private function wreck(): Drift
    {
        return new Drift(new MapPoint(1_000, -500), 600, ['first' => new Current(90, 3_000, 120), new Current(0, 2_000, 60)]);
    }
}
