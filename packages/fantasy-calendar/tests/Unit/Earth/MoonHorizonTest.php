<?php

declare(strict_types=1);

namespace Tilttek\FantasyCalendar\Tests\Unit\Earth;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tilttek\FantasyCalendar\Earth\MoonDay;
use Tilttek\FantasyCalendar\Earth\MoonHorizon;
use Tilttek\FantasyCalendar\Earth\MoonPosition;
use Tilttek\FantasyCalendar\Earth\MoonPresence;
use Tilttek\FantasyCalendar\Earth\Place;
use Tilttek\FantasyCalendar\Exception\OutOfRange;

#[CoversClass(MoonHorizon::class)]
#[CoversClass(MoonPosition::class)]
#[CoversClass(MoonDay::class)]
#[CoversClass(MoonPresence::class)]
#[CoversClass(Place::class)]
final class MoonHorizonTest extends TestCase
{
    /**
     * The example 47.a of Jean Meeus, "Astronomical Algorithms": 12 April 1992 at 0 h of dynamical time, 59 seconds
     * ahead of universal time then.
     */
    public function testTheMoonIsWhereMeeusPlacesIt(): void
    {
        $moon = MoonPosition::at(new DateTimeImmutable('1992-04-11 23:59:01 UTC')->getTimestamp());

        self::assertEqualsWithDelta(134.688, rad2deg($moon->rightAscension), 0.3);
        self::assertEqualsWithDelta(13.768, rad2deg($moon->declination), 0.2);
        self::assertEqualsWithDelta(0.99199, $moon->parallax, 0.003);
    }

    /**
     * The day the tests of the `suncalc` library pin, at 50.5° N, 30.5° E, whose own estimate is a few minutes off.
     */
    public function testADayNearKyivAgreesWithSuncalcWithinTenMinutes(): void
    {
        $day = new MoonHorizon(new Place(50.5, 30.5))->day(new DateTimeImmutable('2013-03-04 UTC'));

        self::assertSame(MoonPresence::CrossesHorizon, $day->presence);
        self::assertEqualsWithDelta(new DateTimeImmutable('2013-03-04 23:54:29 UTC')->getTimestamp(), $day->rise?->getTimestamp(), 600);
        self::assertEqualsWithDelta(new DateTimeImmutable('2013-03-04 07:47:58 UTC')->getTimestamp(), $day->set?->getTimestamp(), 600);
    }

    public function testTheTimesArePinnedToTheSecond(): void
    {
        $day = $this->montreal()->day(new DateTimeImmutable('2026-12-24 15:00 America/Toronto'));

        self::assertSame(['2026-12-24T16:51:36-05:00', '2026-12-24T08:25:55-05:00'], [$day->rise?->format('c'), $day->set?->format('c')]);
    }

    public function testTheMoonIsUpFromItsRiseToItsSet(): void
    {
        $moon = $this->montreal();
        $arrival = new DateTimeImmutable('2026-12-24 12:00 America/Toronto');
        $rise = $moon->nextRise($arrival);

        self::assertFalse($moon->isUp($arrival));
        self::assertFalse($moon->isUp($rise->setTimestamp($rise->getTimestamp() - 1)));
        self::assertTrue($moon->isUp($rise));
        self::assertEquals($moon->day($arrival)->rise, $rise);
        self::assertSame('America/Toronto', $rise->getTimezone()->getName());
    }

    public function testTheNextRiseComesAfterTheMoment(): void
    {
        $moon = $this->montreal();
        $rise = $moon->nextRise(new DateTimeImmutable('2026-12-24 12:00 America/Toronto'));
        $before = $rise->setTimestamp($rise->getTimestamp() - 1);

        self::assertEquals($rise, $moon->nextRise($before));

        $next = $moon->nextRise($rise);
        self::assertSame('2026-12-25', $next->format('Y-m-d'));
        self::assertEqualsWithDelta(25 * 3600, $next->getTimestamp() - $rise->getTimestamp(), 3600);
    }

    public function testAMoonAlreadyUpAllDayRisesAgainDaysLater(): void
    {
        $longyearbyen = new MoonHorizon(new Place(78.22, 15.65));
        $arrival = new DateTimeImmutable('2026-12-22 12:00 Arctic/Longyearbyen');
        $day = $longyearbyen->day($arrival);

        self::assertTrue($longyearbyen->isUp($arrival));
        self::assertSame([MoonPresence::AlwaysUp, null, null], [$day->presence, $day->rise, $day->set]);
        self::assertSame('2026-12-28', $longyearbyen->nextRise($arrival)->format('Y-m-d'));

        $down = $longyearbyen->day(new DateTimeImmutable('2026-12-10 12:00 Arctic/Longyearbyen'));
        self::assertSame([MoonPresence::AlwaysDown, null, null], [$down->presence, $down->rise, $down->set]);
    }

    public function testADayMayHaveARiseOrASetAlone(): void
    {
        $longyearbyen = new MoonHorizon(new Place(78.22, 15.65));
        $riseAlone = $longyearbyen->day(new DateTimeImmutable('2026-12-17 Arctic/Longyearbyen'));
        $setAlone = $longyearbyen->day(new DateTimeImmutable('2026-12-02 Arctic/Longyearbyen'));

        self::assertSame([MoonPresence::CrossesHorizon, '2026-12-17', null], [$riseAlone->presence, $riseAlone->rise?->format('Y-m-d'), $riseAlone->set]);
        self::assertSame([MoonPresence::CrossesHorizon, null, '2026-12-02'], [$setAlone->presence, $setAlone->rise, $setAlone->set?->format('Y-m-d')]);
    }

    /**
     * Every rise belongs to one civil day, across the days the clocks change: 14 March in Toronto, 4 April on Lord Howe.
     */
    #[TestWith(['America/Toronto', 45.5088, -73.5542])]
    #[TestWith(['Australia/Lord_Howe', -31.55, 159.08])]
    public function testTheDaysShareTheRisesAcrossAClockChange(string $zone, float $latitude, float $longitude): void
    {
        $moon = new MoonHorizon(new Place($latitude, $longitude));
        $day = new DateTimeImmutable('2027-03-05 '.$zone);
        $rise = $moon->nextRise($day->setTimestamp($day->getTimestamp() - 1));

        for (; $day->format('m-d') < '04-15'; $day = $day->modify('+1 day')) {
            $found = $moon->day($day)->rise;

            if ($rise->format('Y-m-d') !== $day->format('Y-m-d')) {
                self::assertNull($found, $day->format('Y-m-d'));

                continue;
            }

            self::assertEquals($rise, $found);
            $rise = $moon->nextRise($rise);
        }
    }

    public function testARiseOnTheFirstOrLastSecondOfADayIsOfThatDay(): void
    {
        $moon = $this->montreal();
        $rise = $moon->nextRise(new DateTimeImmutable('2026-12-24 12:00 UTC'));

        $seconds = $rise->getTimestamp() % 86_400;
        self::assertGreaterThan(0, $seconds);
        $first = new DateTimeImmutable('@'.$rise->getTimestamp())->setTimezone($this->offset(-$seconds));
        self::assertSame('00:00:00', $first->format('H:i:s'));
        self::assertEquals($first, $moon->day($first)->rise);
        self::assertNotEquals($first, $moon->day($first->modify('-1 day'))->rise);

        $last = new DateTimeImmutable('@'.$rise->getTimestamp())->setTimezone($this->offset(86_399 - $seconds));
        self::assertSame('23:59:59', $last->format('H:i:s'));
        self::assertEquals($last, $moon->day($last)->rise);
        self::assertNotEquals($last, $moon->day($last->modify('+1 day'))->rise);
    }

    #[TestWith(['0999-12-31 12:00 UTC', 999])]
    #[TestWith(['3000-01-01 12:00 UTC', 3000])]
    public function testAYearTooFarIsRefused(string $moment, int $year): void
    {
        $moon = $this->montreal();
        $moment = new DateTimeImmutable($moment);

        foreach ([static fn (): bool => $moon->isUp($moment), static fn (): DateTimeImmutable => $moon->nextRise($moment), static fn (): MoonDay => $moon->day($moment)] as $ask) {
            try {
                $ask();
                self::fail('The year is refused.');
            } catch (OutOfRange $outOfRange) {
                self::assertSame('The moon of the Earth is computed from the year 1000 to 2999; it is '.$year.'.', $outOfRange->getMessage());
            }
        }
    }

    public function testTheYearsAtTheLimitsAreTaken(): void
    {
        self::assertSame('1000', $this->montreal()->nextRise(new DateTimeImmutable('1000-01-01 UTC'))->format('Y'));
        self::assertSame(MoonPresence::CrossesHorizon, $this->montreal()->day(new DateTimeImmutable('2999-12-31 UTC'))->presence);
    }

    #[TestWith([90.0, 180.0])]
    #[TestWith([-90.0, -180.0])]
    public function testAPlaceGoesToThePoles(float $latitude, float $longitude): void
    {
        $place = new Place($latitude, $longitude);

        self::assertSame([$latitude, $longitude], [$place->latitude, $place->longitude]);
        self::assertNotSame(MoonPresence::CrossesHorizon, new MoonHorizon($place)->day(new DateTimeImmutable('2026-12-22 UTC'))->presence);
    }

    #[TestWith([90.5, 0.0])]
    #[TestWith([-90.5, 0.0])]
    #[TestWith([0.0, 180.5])]
    #[TestWith([0.0, -180.5])]
    #[TestWith([\NAN, 0.0])]
    #[TestWith([0.0, \NAN])]
    public function testAPlaceOffTheEarthIsRefused(float $latitude, float $longitude): void
    {
        $this->expectException(OutOfRange::class);
        $this->expectExceptionMessageIsOrContains('A place lies from -90 to 90 degrees of latitude and from -180 to 180 of longitude.');

        new Place($latitude, $longitude);
    }

    private function offset(int $seconds): DateTimeZone
    {
        return new DateTimeZone(\sprintf('%s%s', $seconds < 0 ? '-' : '+', gmdate('H:i:s', abs($seconds))));
    }

    private function montreal(): MoonHorizon
    {
        return new MoonHorizon(new Place(45.5088, -73.5542));
    }
}
