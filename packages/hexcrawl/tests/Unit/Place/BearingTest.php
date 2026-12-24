<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\Place;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\Orientation;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Place\Bearing;
use Tilttek\Hexcrawl\Place\Compass;

#[CoversClass(Bearing::class)]
#[CoversClass(Compass::class)]
final class BearingTest extends TestCase
{
    #[DataProvider('hints')]
    public function testTheHintIsTheNearestWind(Orientation $orientation, int $q, int $r, ?Compass $wind): void
    {
        self::assertSame($wind, Bearing::from(new Axial(4, -7), new Axial(4 + $q, -7 + $r), $orientation));
    }

    /**
     * @return iterable<string, array{Orientation, int, int, Compass|null}>
     */
    public static function hints(): iterable
    {
        $hints = [
            'pointy' => [
                [1, 0, Compass::East], [1, -1, Compass::NorthEast], [1, -2, Compass::North], [0, -1, Compass::NorthWest],
                [-1, 0, Compass::West], [-1, 1, Compass::SouthWest], [-1, 2, Compass::South], [0, 1, Compass::SouthEast],
                [0, 0, null],
                // 21.4° and 22.7° north of the east, then 19.1° and 23.0° east of the north.
                [19, -7, Compass::East], [18, -7, Compass::NorthEast],
                [12, -15, Compass::North], [13, -15, Compass::NorthEast],
            ],
            'flat' => [
                [0, -1, Compass::North], [2, -1, Compass::East], [1, -1, Compass::NorthEast], [1, 0, Compass::SouthEast],
                [0, 1, Compass::South], [-2, 1, Compass::West], [-1, 1, Compass::SouthWest], [-1, 0, Compass::NorthWest],
                [0, 0, null],
                // 19.1° and 23.0° north of the east, then 21.4° and 22.7° east of the north.
                [15, -12, Compass::East], [15, -13, Compass::NorthEast],
                [7, -19, Compass::North], [7, -18, Compass::NorthEast],
            ],
        ];
        foreach ($hints as $orientation => $list) {
            foreach ($list as [$q, $r, $wind]) {
                yield \sprintf('%s %d,%d', $orientation, $q, $r) => [Orientation::from($orientation), $q, $r, $wind];
            }
        }
    }

    public function testEveryHintAgreesWithTheAngle(): void
    {
        $winds = [Compass::East, Compass::SouthEast, Compass::South, Compass::SouthWest, Compass::West, Compass::NorthWest, Compass::North, Compass::NorthEast];
        $here = new Axial(0, 0);
        foreach ($here->area(12) as $hex) {
            if ($hex->equals($here)) {
                continue;
            }

            $pointy = atan2(1.5 * $hex->r, sqrt(3) * ($hex->q + $hex->r / 2));
            $flat = atan2(sqrt(3) * ($hex->r + $hex->q / 2), 1.5 * $hex->q);
            self::assertSame($winds[((int) round($pointy / (\M_PI / 4)) + 8) % 8], Bearing::from($here, $hex, Orientation::Pointy), $hex->key());
            self::assertSame($winds[((int) round($flat / (\M_PI / 4)) + 8) % 8], Bearing::from($here, $hex, Orientation::Flat), $hex->key());
        }
    }

    public function testTheLookoutIsNearTheOrigin(): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('The q of a lookout');

        Bearing::from(new Axial(1025, 0), new Axial(0, 0), Orientation::Pointy);
    }

    public function testThePlaceIsNearTheOrigin(): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('The r of a place');

        Bearing::from(new Axial(0, 0), new Axial(0, 1025), Orientation::Pointy);
    }
}
