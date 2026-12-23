<?php

declare(strict_types=1);

namespace Tilttek\Weather\Tests\Unit\Wind;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Weather\Exception\InvalidReading;
use Tilttek\Weather\Wind\CompassPoint;
use Tilttek\Weather\Wind\PrevailingWind;
use Tilttek\Weather\Wind\WindReading;

#[CoversClass(PrevailingWind::class)]
#[CoversClass(WindReading::class)]
#[CoversClass(CompassPoint::class)]
final class PrevailingWindTest extends TestCase
{
    /**
     * @return iterable<string, array{list<array{float, float}>, float, float, CompassPoint}>
     */
    public static function winds(): iterable
    {
        yield 'around the north' => [[[350, 1], [10, 1]], 0.0, cos(deg2rad(10)), CompassPoint::North];
        yield 'a longer watch counts more' => [[[0, 1], [90, 3]], 71.565051, sqrt(10) / 4, CompassPoint::East];
        yield 'opposite winds of unequal watches' => [[[90, 2], [270, 1]], 90.0, 1 / 3, CompassPoint::East];
        yield 'west of the north' => [[[270, 1], [0, 1]], 315.0, sqrt(2) / 2, CompassPoint::NorthWest];
        yield 'one watch' => [[[200, 0.5]], 200.0, 1.0, CompassPoint::South];
        yield 'the same wind all day' => [[[37, 1], [37, 1], [37, 1]], 37.0, 1.0, CompassPoint::NorthEast];
    }

    /**
     * @param list<array{float, float}> $watches
     */
    #[DataProvider('winds')]
    public function testTheMeanFollowsTheCircle(array $watches, float $from, float $steadiness, CompassPoint $point): void
    {
        $readings = array_map(static fn (array $watch): WindReading => new WindReading($watch[0], $watch[1]), $watches);
        $wind = PrevailingWind::of($readings);

        self::assertSame($from, $wind->from);
        self::assertEqualsWithDelta($steadiness, $wind->steadiness, 1e-9);
        self::assertLessThanOrEqual(1.0, $wind->steadiness);
        self::assertSame($point, $wind->point());
        self::assertSame($readings, $wind->readings);
    }

    /**
     * @return iterable<string, array{list<float>}>
     */
    public static function cancelled(): iterable
    {
        yield 'east and west' => [[90.0, 270.0]];
        yield 'three thirds of the circle' => [[10.0, 130.0, 250.0]];
    }

    /**
     * @param list<float> $directions
     */
    #[DataProvider('cancelled')]
    public function testWindsThatCancelHaveNoDirectionAndKeepTheirReadings(array $directions): void
    {
        $wind = PrevailingWind::of(array_map(static fn (float $from): WindReading => new WindReading($from), $directions));

        self::assertNull($wind->from);
        self::assertNull($wind->point());
        self::assertSame(0.0, $wind->steadiness);
        self::assertSame($directions, array_map(static fn (WindReading $reading): float => $reading->from, $wind->readings));
    }

    public function testAReadingNamesItsPoint(): void
    {
        self::assertSame(0.0, new WindReading(360)->from);
        self::assertSame(1.0, new WindReading(0)->duration);
        self::assertSame(1_000_000.0, new WindReading(0, 1_000_000)->duration);
        self::assertSame(
            [CompassPoint::North, CompassPoint::North, CompassPoint::NorthEast, CompassPoint::East, CompassPoint::SouthEast, CompassPoint::South, CompassPoint::SouthWest, CompassPoint::West, CompassPoint::NorthWest, CompassPoint::North],
            array_map(static fn (float $from): CompassPoint => new WindReading($from)->point(), [0, 22.4, 22.5, 90, 135, 180, 225, 270, 337.4, 337.5]),
        );
    }

    public function testTheNorthIsWrittenWithoutASign(): void
    {
        self::assertSame('0', (string) PrevailingWind::of([new WindReading(350), new WindReading(10)])->from);
    }

    public function testADayOfWatchesIsSummedUp(): void
    {
        self::assertSame(90.0, PrevailingWind::of(array_fill(0, 10_000, new WindReading(90)))->from);
    }

    /**
     * @return iterable<string, array{Closure(): mixed, string}>
     */
    public static function refused(): iterable
    {
        yield 'no reading' => [static fn (): PrevailingWind => PrevailingWind::of([]), 'A prevailing wind sums up 1 to 10000 readings.'];
        yield 'too many readings' => [static fn (): PrevailingWind => PrevailingWind::of(array_fill(0, 10_001, new WindReading(0))), 'A prevailing wind sums up 1 to 10000 readings.'];
        yield 'a direction below 0' => [static fn (): WindReading => new WindReading(-0.5), 'The direction of a wind is from 0 to 360 degrees.'];
        yield 'a direction past the circle' => [static fn (): WindReading => new WindReading(360.5), 'The direction of a wind is from 0 to 360 degrees.'];
        yield 'a direction not a number' => [static fn (): WindReading => new WindReading(\NAN), 'The direction of a wind is from 0 to 360 degrees.'];
        yield 'no duration' => [static fn (): WindReading => new WindReading(0, 0), 'The duration of a watch is above 0 and up to 1000000.'];
        yield 'too long a duration' => [static fn (): WindReading => new WindReading(0, 1_000_000.5), 'The duration of a watch is above 0 and up to 1000000.'];
        yield 'a duration not a number' => [static fn (): WindReading => new WindReading(0, \NAN), 'The duration of a watch is above 0 and up to 1000000.'];
    }

    /**
     * @param Closure(): mixed $build
     */
    #[DataProvider('refused')]
    public function testWhatIsNotAWindIsRefused(Closure $build, string $message): void
    {
        $this->expectException(InvalidReading::class);
        $this->expectExceptionMessageIsOrContains($message);

        $build();
    }
}
