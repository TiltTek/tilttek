<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\Route;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\OffsetLayout;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Relief\HeightMap;
use Tilttek\Hexcrawl\Route\Climb;
use Tilttek\Hexcrawl\Route\Route;

#[CoversClass(Climb::class)]
#[CoversClass(Route::class)]
final class ClimbTest extends TestCase
{
    public function testThePassClimbsAndComesDownWhereTheValleyStaysLevel(): void
    {
        $map = HeightMap::fromRows(OffsetLayout::OddRows, [
            [200, 350, 250, 300, 200],
            [200, 200, 200, 200, 200],
        ]);
        $pass = new Route([new Axial(0, 0), new Axial(1, 0), new Axial(2, 0), new Axial(3, 0), new Axial(4, 0)]);
        $valley = new Route([new Axial(0, 1), new Axial(1, 1), new Axial(2, 1), new Axial(3, 1), new Axial(4, 1)]);

        $climb = Climb::along($map, $pass);
        self::assertSame([200, 200], [$climb->ascent, $climb->descent]);
        self::assertSame([0, 0], [Climb::along($map, $valley)->ascent, Climb::along($map, $valley)->descent]);
        self::assertSame(4, $pass->length());
    }

    public function testDeclaredAltitudesAreSummedAsTheyAre(): void
    {
        $climb = Climb::ofAltitudes([500, 480, 520, 520, 400]);

        self::assertSame([40, 140], [$climb->ascent, $climb->descent]);
        self::assertSame([0, 0], [Climb::ofAltitudes([12])->ascent, Climb::ofAltitudes([])->descent]);
    }

    public function testADeclaredAltitudeIsAtMostAMillionMetresFromZero(): void
    {
        self::assertSame(2_000_000, Climb::ofAltitudes([-1_000_000, 1_000_000])->ascent);

        foreach ([[-1_000_001, 0], [0, 1_000_001]] as $altitudes) {
            try {
                Climb::ofAltitudes($altitudes);
                self::fail('An altitude beyond a million metres is accepted.');
            } catch (InvalidMap $exception) {
                self::assertStringStartsWith('An altitude of a route must be from -1000000 to 1000000,', $exception->getMessage());
            }
        }
    }

    public function testARouteGoesFromNeighbourToNeighbour(): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('Hexagon 2 of the route, 3,0, is not a neighbour of the one before.');

        new Route([new Axial(0, 0), new Axial(1, 0), new Axial(3, 0)]);
    }

    public function testARouteStaysOnTheSameHexagonNoStep(): void
    {
        $this->expectException(InvalidMap::class);

        new Route([new Axial(0, 0), new Axial(0, 0)]);
    }

    public function testARouteHasAHexagon(): void
    {
        self::assertSame(0, new Route([new Axial(0, 0)])->length());

        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('The hexagons of a route must be from 1 to 10000, 0 given.');

        new Route([]);
    }

    public function testARouteHasAtMostTenThousandHexagons(): void
    {
        $hexes = array_map(static fn (int $q): Axial => new Axial($q, 0), range(0, 9999));
        self::assertSame(9999, new Route($hexes)->length());

        $this->expectException(InvalidMap::class);

        new Route([...$hexes, new Axial(10_000, 0)]);
    }

    public function testTheClimbOfARouteOffTheMapIsRefused(): void
    {
        $this->expectException(InvalidMap::class);

        Climb::along(HeightMap::fromRows(OffsetLayout::OddRows, [[1]]), new Route([new Axial(0, 0), new Axial(1, 0)]));
    }
}
