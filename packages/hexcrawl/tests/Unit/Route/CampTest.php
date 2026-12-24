<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\Route;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\Orientation;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Place\MapScale;
use Tilttek\Hexcrawl\Route\Camp;
use Tilttek\Hexcrawl\Route\Route;

#[CoversClass(Camp::class)]
final class CampTest extends TestCase
{
    #[DataProvider('days')]
    public function testTheCampIsWhereTheDistanceWalkedEnds(int $metres, string $hex, int $index, int $beyond, int $left): void
    {
        // A ford at 3, a bend, then a refuge at 7.
        $route = new Route([
            new Axial(0, 0), new Axial(1, 0), new Axial(2, 0), new Axial(3, 0),
            new Axial(3, 1), new Axial(3, 2), new Axial(2, 3), new Axial(1, 4),
        ]);
        $camp = Camp::after($route, $metres, new MapScale(Orientation::Pointy, 2000));

        self::assertSame([$hex, $index, $beyond, $left], [$camp->hex->key(), $camp->index, $camp->beyond, $camp->left]);
    }

    /**
     * @return iterable<string, array{int, string, int, int, int}>
     */
    public static function days(): iterable
    {
        yield 'after the bend' => [10_000, '3,2', 5, 0, 0];
        yield 'between two hexagons' => [11_000, '3,2', 5, 1000, 0];
        yield 'a metre before the refuge' => [13_999, '2,3', 6, 1999, 0];
        yield 'at the refuge' => [14_000, '1,4', 7, 0, 0];
        yield 'past the refuge, less than a hexagon' => [15_000, '1,4', 7, 0, 1000];
        yield 'past the refuge' => [16_500, '1,4', 7, 0, 2500];
        yield 'before setting out' => [0, '0,0', 0, 0, 0];
    }

    public function testARouteOfOneHexagonLeavesTheWholeDistance(): void
    {
        $camp = Camp::after(new Route([new Axial(4, 4)]), 1_000_000_000, new MapScale(Orientation::Pointy, 2000));

        self::assertSame([0, 0, 1_000_000_000], [$camp->index, $camp->beyond, $camp->left]);
    }

    #[DataProvider('refusedDistances')]
    public function testARefusedDistance(int $metres): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('A distance in metres must be from 0 to 1000000000,');

        Camp::after(new Route([new Axial(0, 0)]), $metres, new MapScale(Orientation::Pointy, 2000));
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function refusedDistances(): iterable
    {
        yield 'negative' => [-1];
        yield 'too long' => [1_000_000_001];
    }
}
