<?php

declare(strict_types=1);

namespace Tilttek\Travel\Tests\Unit\Sea;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tilttek\Travel\Exception\InvalidTravel;
use Tilttek\Travel\Sea\Causeway;
use Tilttek\Travel\Sea\CausewayVisit;

#[CoversClass(Causeway::class)]
#[CoversClass(CausewayVisit::class)]
final class CausewayTest extends TestCase
{
    private const int TWO_O_CLOCK = 14 * 60;

    public function testTheGroupStartsBackBeforeTheSeaCloses(): void
    {
        $visit = $this->causeway()->visit(self::TWO_O_CLOCK, 20);

        self::assertInstanceOf(CausewayVisit::class, $visit);
        self::assertSame(self::TWO_O_CLOCK, $visit->opensAt);
        self::assertSame(self::TWO_O_CLOCK + 30, $visit->lowTideAt);
        self::assertSame(self::TWO_O_CLOCK + 60, $visit->closesAt);
        self::assertSame(self::TWO_O_CLOCK, $visit->departsAt);
        self::assertSame(self::TWO_O_CLOCK + 20, $visit->reachesAt);
        self::assertSame(self::TWO_O_CLOCK + 40, $visit->leaveBy);
        self::assertSame(20, $visit->minutesThere);
    }

    /**
     * When the group is ready, then when it leaves and when the causeway closes, in minutes from two o'clock.
     */
    #[TestWith([-15, 0, 60])]
    #[TestWith([20, 20, 60])]
    #[TestWith([21, 745, 805])]
    #[TestWith([300, 745, 805])]
    #[TestWith([766, 1_490, 1_550])]
    #[TestWith([-840, -745, -685])]
    #[TestWith([-725, -725, -685])]
    #[TestWith([-724, 0, 60])]
    public function testItWaitsForAnOpeningLongEnough(int $ready, int $departs, int $closes): void
    {
        $visit = $this->causeway()->visit(self::TWO_O_CLOCK + $ready, 20);

        self::assertInstanceOf(CausewayVisit::class, $visit);
        self::assertSame(self::TWO_O_CLOCK + $departs, $visit->departsAt);
        self::assertSame(self::TWO_O_CLOCK + $closes, $visit->closesAt);
        self::assertSame($visit->closesAt - 60, $visit->opensAt);
        self::assertSame($visit->closesAt - 30, $visit->lowTideAt);
    }

    public function testTheWayBackMayTakeLonger(): void
    {
        $visit = new Causeway(100, 10, 50, 200)->visit(90, 15, 45);

        self::assertInstanceOf(CausewayVisit::class, $visit);
        self::assertSame(100, $visit->lowTideAt);
        self::assertSame(105, $visit->reachesAt);
        self::assertSame(105, $visit->leaveBy);
        self::assertSame(0, $visit->minutesThere);
        self::assertNotInstanceOf(CausewayVisit::class, new Causeway(100, 10, 50, 200)->visit(90, 15, 46));
    }

    public function testTheBoundsAreAllowed(): void
    {
        $brief = new Causeway(0, 0, 1, 2);

        self::assertSame([0, 0, 1, 2], [$brief->lowTideAt, $brief->opensBefore, $brief->closesAfter, $brief->cycleMinutes]);
        self::assertNotInstanceOf(CausewayVisit::class, $brief->visit(0, 1));
        self::assertNotInstanceOf(CausewayVisit::class, $brief->visit(10 ** 15, 100_000, 100_000));

        $slow = new Causeway(10 ** 15, 99_999, 0, 100_000);

        self::assertSame(10 ** 15, $slow->visit(10 ** 15 - 99_999, 1, 99_998)?->closesAt);
        self::assertSame(745, new Causeway(0, 1, 0)->cycleMinutes);
    }

    #[TestWith([-1, 1, 1, 10, 'The minute of a low tide is 0 to 1000000000000000, not -1.'])]
    #[TestWith([10 ** 15 + 1, 1, 1, 10, 'The minute of a low tide is 0 to 1000000000000000, not 1000000000000001.'])]
    #[TestWith([0, 1, 0, 1, 'The minutes between two low tides is 2 to 100000, not 1.'])]
    #[TestWith([0, 1, 1, 100_001, 'The minutes between two low tides is 2 to 100000, not 100001.'])]
    #[TestWith([0, -1, 5, 10, 'The minutes a causeway is clear before a low tide is 0 to 10, not -1.'])]
    #[TestWith([0, 5, -1, 10, 'The minutes a causeway is clear after a low tide is 0 to 10, not -1.'])]
    #[TestWith([0, 0, 0, 10, 'A causeway is clear for 1 to 9 minutes of a tide of 10, not 0.'])]
    #[TestWith([0, 5, 5, 10, 'A causeway is clear for 1 to 9 minutes of a tide of 10, not 10.'])]
    public function testATideOutOfBoundsIsRefused(int $lowTideAt, int $opensBefore, int $closesAfter, int $cycle, string $message): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIs($message);

        new Causeway($lowTideAt, $opensBefore, $closesAfter, $cycle);
    }

    #[TestWith([-1, 1, 1, 'The minute a group is ready to cross is 0 to 1000000000000000, not -1.'])]
    #[TestWith([10 ** 15 + 1, 1, 1, 'The minute a group is ready to cross is 0 to 1000000000000000, not 1000000000000001.'])]
    #[TestWith([0, 0, 1, 'The minutes to cross a causeway is 1 to 100000, not 0.'])]
    #[TestWith([0, 100_001, 1, 'The minutes to cross a causeway is 1 to 100000, not 100001.'])]
    #[TestWith([0, 1, 0, 'The minutes to cross a causeway back is 1 to 100000, not 0.'])]
    #[TestWith([0, 1, 100_001, 'The minutes to cross a causeway back is 1 to 100000, not 100001.'])]
    public function testAVisitOutOfBoundsIsRefused(int $from, int $out, int $back, string $message): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIs($message);

        $this->causeway()->visit($from, $out, $back);
    }

    /**
     * Clear from two to three in the afternoon.
     */
    private function causeway(): Causeway
    {
        return new Causeway(self::TWO_O_CLOCK + 30, 30, 30);
    }
}
