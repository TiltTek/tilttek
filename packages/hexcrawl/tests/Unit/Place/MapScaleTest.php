<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\Place;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\Orientation;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Place\MapScale;
use Tilttek\Hexcrawl\Plane;

#[CoversClass(MapScale::class)]
#[CoversClass(Plane::class)]
final class MapScaleTest extends TestCase
{
    public function testADistanceIsAsTheCrowFliesAndIncluded(): void
    {
        $scale = new MapScale(Orientation::Pointy, 1000);

        // Across a corner, √3 = 1.732 05… steps.
        self::assertFalse($scale->isWithin(new Axial(0, 0), new Axial(1, 1), 1732));
        self::assertTrue($scale->isWithin(new Axial(0, 0), new Axial(1, 1), 1733));
        self::assertTrue($scale->isWithin(new Axial(3, -5), new Axial(5, -5), 2000));
        self::assertFalse($scale->isWithin(new Axial(3, -5), new Axial(5, -5), 1999));
        self::assertTrue($scale->isWithin(new Axial(3, -5), new Axial(4, -6), 1000), 'every neighbour is one step away');
        self::assertTrue($scale->isWithin(new Axial(2, 2), new Axial(2, 2), 0));
    }

    public function testTheLargestValuesStayExact(): void
    {
        $scale = new MapScale(Orientation::Flat, 100_000);
        $ends = [new Axial(-1024, 0), new Axial(1024, 0)];

        self::assertTrue($scale->isWithin($ends[0], $ends[1], 204_800_000));
        self::assertFalse($scale->isWithin($ends[0], $ends[1], 204_799_999));
        self::assertTrue($scale->isWithin($ends[0], $ends[1], 1_000_000_000));
    }

    #[DataProvider('refusedMetres')]
    public function testAHexagonMeasuresAMetreAtLeast(int $metres): void
    {
        self::assertSame(1, new MapScale(Orientation::Flat, 1)->hexMetres);

        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('The metres of a hexagon must be from 1 to 100000, %d given.', $metres));

        new MapScale(Orientation::Flat, $metres);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function refusedMetres(): iterable
    {
        yield 'none' => [0];
        yield 'too many' => [100_001];
    }

    #[DataProvider('refusedDistances')]
    public function testARefusedDistance(Axial $a, Axial $b, int $metres, string $message): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains($message);

        new MapScale(Orientation::Flat, 1)->isWithin($a, $b, $metres);
    }

    /**
     * @return iterable<string, array{Axial, Axial, int, string}>
     */
    public static function refusedDistances(): iterable
    {
        yield 'negative' => [new Axial(0, 0), new Axial(0, 0), -1, 'A distance in metres must be from 0 to 1000000000, -1 given.'];
        yield 'too large' => [new Axial(0, 0), new Axial(0, 0), 1_000_000_001, 'A distance in metres'];
        yield 'first place' => [new Axial(1025, 0), new Axial(0, 0), 1, 'The q of a place'];
        yield 'second place' => [new Axial(0, 0), new Axial(0, 1025), 1, 'The r of a place'];
    }
}
