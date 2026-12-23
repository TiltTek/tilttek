<?php

declare(strict_types=1);

namespace Tilttek\Weather\Tests\Unit\Snow;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Weather\Exception\InvalidReading;
use Tilttek\Weather\Snow\SnowEstimate;
use Tilttek\Weather\Snow\SnowReading;

#[CoversClass(SnowEstimate::class)]
#[CoversClass(SnowReading::class)]
#[CoversClass(InvalidReading::class)]
final class SnowEstimateTest extends TestCase
{
    public function testTheNearerShelterCountsMore(): void
    {
        $readings = [new SnowReading('lake', 10, 2), new SnowReading('pass', 40, 4)];

        $estimate = SnowEstimate::between($readings);
        self::assertEqualsWithDelta(20.0, $estimate->depth, 1e-9);
        self::assertNull($estimate->measuredAt);
        self::assertFalse($estimate->isMeasured());

        self::assertEqualsWithDelta(16.0, SnowEstimate::between($readings, 2)->depth, 1e-9);
        self::assertEqualsWithDelta(20.0, SnowEstimate::between(array_reverse($readings))->depth, 1e-9);
    }

    public function testOnAShelterTheDepthIsItsReading(): void
    {
        $estimate = SnowEstimate::between([new SnowReading('pass', 40, 6), new SnowReading('lake', 10, 0), new SnowReading('lake again', 10, 0)]);

        self::assertSame([10.0, 'lake', true], [$estimate->depth, $estimate->measuredAt, $estimate->isMeasured()]);
        self::assertSame(10.0, SnowEstimate::between([new SnowReading('lake', 10, 0)])->depth);
    }

    public function testTheEstimateHoldsAtTheLimits(): void
    {
        self::assertSame(10_000.0, SnowEstimate::between([new SnowReading('peak', 10_000, \PHP_FLOAT_MIN)], 10)->depth);
        self::assertEqualsWithDelta(5.0, SnowEstimate::between([new SnowReading('a', 0, \PHP_FLOAT_MIN), new SnowReading('b', 10, \PHP_FLOAT_MIN)], 10)->depth, 1e-9);
        self::assertSame(0.0, SnowEstimate::between([new SnowReading('a', 0, \PHP_FLOAT_MIN), new SnowReading('b', 10, \PHP_FLOAT_MAX)])->depth);
        self::assertEqualsWithDelta(3.0, SnowEstimate::between(array_fill(0, 1000, new SnowReading('a', 3, 7)))->depth, 1e-9);
    }

    /**
     * @return iterable<string, array{Closure(): mixed, string}>
     */
    public static function refused(): iterable
    {
        $reading = new SnowReading('a', 1, 1);

        yield 'no reading' => [static fn (): SnowEstimate => SnowEstimate::between([]), 'An estimate of the snow takes 1 to 1000 readings.'];
        yield 'too many readings' => [static fn (): SnowEstimate => SnowEstimate::between(array_fill(0, 1001, $reading)), 'An estimate of the snow takes 1 to 1000 readings.'];
        yield 'an exponent too low' => [static fn (): SnowEstimate => SnowEstimate::between([$reading], 0), 'The exponent of the distance is from 1 to 10; it is 0.'];
        yield 'an exponent too high' => [static fn (): SnowEstimate => SnowEstimate::between([$reading], 11), 'The exponent of the distance is from 1 to 10; it is 11.'];
        yield 'two depths for one spot' => [static fn (): SnowEstimate => SnowEstimate::between([new SnowReading('a', 1, 0), new SnowReading('b', 2, 0)]), 'Two readings of the same spot, "a" and "b", give different depths.'];
        yield 'a depth below the ground' => [static fn (): SnowReading => new SnowReading('a', -0.5, 1), 'The depth of the snow is from 0 to 10000 centimetres.'];
        yield 'a depth too deep' => [static fn (): SnowReading => new SnowReading('a', 10_000.5, 1), 'The depth of the snow is from 0 to 10000 centimetres.'];
        yield 'a depth not a number' => [static fn (): SnowReading => new SnowReading('a', \NAN, 1), 'The depth of the snow is from 0 to 10000 centimetres.'];
        yield 'a negative distance' => [static fn (): SnowReading => new SnowReading('a', 1, -0.5), 'The distance of a reading is a finite number, 0 or more.'];
        yield 'an infinite distance' => [static fn (): SnowReading => new SnowReading('a', 1, \INF), 'The distance of a reading is a finite number, 0 or more.'];
        yield 'a distance not a number' => [static fn (): SnowReading => new SnowReading('a', 1, \NAN), 'The distance of a reading is a finite number, 0 or more.'];
    }

    /**
     * @param Closure(): mixed $build
     */
    #[DataProvider('refused')]
    public function testWhatIsNotAReadingIsRefused(Closure $build, string $message): void
    {
        $this->expectException(InvalidReading::class);
        $this->expectExceptionMessageIsOrContains($message);

        $build();
    }
}
