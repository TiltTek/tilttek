<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\Place;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\Orientation;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Place\Lighthouse;
use Tilttek\Hexcrawl\Place\MapScale;

#[CoversClass(Lighthouse::class)]
final class LighthouseTest extends TestCase
{
    public function testTheLightReachesTheBoatsOfItsSector(): void
    {
        $scale = new MapScale(Orientation::Flat, 1000);
        $lighthouse = new Lighthouse(new Axial(0, 0), 350, 10, 2000);

        self::assertTrue($lighthouse->reaches(new Axial(0, -1), $scale));
        self::assertTrue($lighthouse->reaches(new Axial(0, -2), $scale), 'exactly at its reach');
        self::assertTrue($lighthouse->reaches(new Axial(0, 0), $scale), 'the lighthouse itself');
        self::assertFalse($lighthouse->reaches(new Axial(0, 1), $scale), 'behind it');
        self::assertFalse($lighthouse->reaches(new Axial(0, -3), $scale), 'beyond its reach');
        self::assertFalse($lighthouse->reaches(new Axial(1, -1), $scale), 'beside the sector');
    }

    public function testALightThatIsOutReachesNothing(): void
    {
        $scale = new MapScale(Orientation::Flat, 1000);

        self::assertFalse(new Lighthouse(new Axial(0, 0), 0, 0, 2000, false)->reaches(new Axial(0, -1), $scale));
        self::assertTrue(new Lighthouse(new Axial(0, 0), 0, 0, 2000)->reaches(new Axial(0, -1), $scale));
    }

    #[DataProvider('sectors')]
    public function testTheNeighboursASectorLights(Orientation $orientation, int $from, int $to, string $lit): void
    {
        $lighthouse = new Lighthouse(new Axial(3, -2), $from, $to, 1000);
        $scale = new MapScale($orientation, 1000);
        $reached = '';
        foreach ($lighthouse->hex->neighbors() as $direction => $hex) {
            $reached .= $lighthouse->reaches($hex, $scale) ? $direction : '';
        }

        self::assertSame($lit, $reached);
    }

    /**
     * The headings of the six neighbours: 90, 30, 330, 270, 210 and 150 with points up; 120, 60, 0, 300, 240 and 180
     * with a side up.
     *
     * @return iterable<string, array{Orientation, int, int, string}>
     */
    public static function sectors(): iterable
    {
        yield 'pointy, the whole circle' => [Orientation::Pointy, 0, 360, '012345'];
        yield 'pointy, from 30 to 90, both on a neighbour' => [Orientation::Pointy, 30, 90, '01'];
        yield 'pointy, just inside both' => [Orientation::Pointy, 31, 89, ''];
        yield 'pointy, across the north' => [Orientation::Pointy, -30, 30, '12'];
        yield 'pointy, half a circle' => [Orientation::Pointy, 90, 270, '0345'];
        yield 'pointy, the other half' => [Orientation::Pointy, 270, 90, '0123'];
        yield 'pointy, a degree under half a circle' => [Orientation::Pointy, 90, 269, '045'];
        yield 'pointy, a degree over half a circle' => [Orientation::Pointy, 90, 271, '0345'];
        yield 'pointy, nearly all, but the east' => [Orientation::Pointy, 91, 89, '12345'];
        yield 'pointy, 340 degrees' => [Orientation::Pointy, 160, 140, '01234'];
        yield 'pointy, turned twice round' => [Orientation::Pointy, 750, -630, '01'];
        yield 'pointy, turned twice round, just inside both' => [Orientation::Pointy, 751, -631, ''];
        yield 'flat, from 0 to 60' => [Orientation::Flat, 0, 60, '12'];
        yield 'flat, just inside both' => [Orientation::Flat, 1, 59, ''];
        yield 'flat, half a circle' => [Orientation::Flat, 60, 240, '0145'];
        yield 'flat, wide' => [Orientation::Flat, 60, 0, '012345'];
        yield 'flat, 300 to 240' => [Orientation::Flat, 301, 239, '0125'];
    }

    public function testEveryHexagonIsOnTheSideOfItsAngle(): void
    {
        $lighthouse = new Lighthouse(new Axial(0, 0), 17, 143, 20_000);
        foreach ([Orientation::Pointy, Orientation::Flat] as $orientation) {
            $scale = new MapScale($orientation, 1000);
            foreach ($lighthouse->hex->area(15) as $hex) {
                [$east, $south] = Orientation::Pointy === $orientation
                    ? [sqrt(3) * ($hex->q + $hex->r / 2), 1.5 * $hex->r]
                    : [1.5 * $hex->q, sqrt(3) * ($hex->r + $hex->q / 2)];
                $heading = rad2deg(atan2($east, -$south));
                $expected = $hex->equals($lighthouse->hex) || ($heading >= 17 && $heading <= 143);

                self::assertSame($expected, $lighthouse->reaches($hex, $scale), $orientation->value.' '.$hex->key());
            }
        }
    }

    #[DataProvider('refusedLighthouses')]
    public function testARefusedLighthouse(Axial $hex, int $metres, string $message): void
    {
        self::assertSame(1, new Lighthouse(new Axial(0, 0), 0, 0, 1)->metres);

        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains($message);

        new Lighthouse($hex, 0, 0, $metres);
    }

    /**
     * @return iterable<string, array{Axial, int, string}>
     */
    public static function refusedLighthouses(): iterable
    {
        yield 'no reach' => [new Axial(0, 0), 0, 'The reach of a lighthouse must be from 1 to 1000000000, 0 given.'];
        yield 'too long a reach' => [new Axial(0, 0), 1_000_000_001, 'The reach of a lighthouse'];
        yield 'too far' => [new Axial(1025, 0), 1, 'The q of a lighthouse'];
    }

    public function testTheBoatIsNearTheOriginEvenWithTheLightOut(): void
    {
        $this->expectException(InvalidMap::class);

        new Lighthouse(new Axial(0, 0), 0, 0, 1, false)->reaches(new Axial(1025, 0), new MapScale(Orientation::Flat, 1));
    }
}
