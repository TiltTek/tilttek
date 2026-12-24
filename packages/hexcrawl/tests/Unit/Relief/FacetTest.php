<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\Relief;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Plane;
use Tilttek\Hexcrawl\Relief\Facet;

#[CoversClass(Facet::class)]
#[CoversClass(Plane::class)]
final class FacetTest extends TestCase
{
    public function testTheAltitudeOfARefugeFollowsTheSlope(): void
    {
        $refuge = new Axial(1, 1);

        self::assertSame(600, new Facet(new Axial(0, 0), 300, new Axial(3, 0), 600, new Axial(0, 3), 900)->altitudeAt($refuge));
        self::assertSame(630, new Facet(new Axial(0, 0), 390, new Axial(3, 0), 600, new Axial(0, 3), 900)->altitudeAt($refuge));
        self::assertSame(630, new Facet(new Axial(0, 3), 900, new Axial(3, 0), 600, new Axial(0, 0), 390)->altitudeAt($refuge), 'whichever way round');
    }

    public function testEachCornerWeighsByItsNearness(): void
    {
        $facet = new Facet(new Axial(-4, 1), -100, new Axial(2, 1), 500, new Axial(-1, 7), 2000);

        self::assertSame([-100, 500, 2000], [$facet->altitudeAt(new Axial(-4, 1)), $facet->altitudeAt(new Axial(2, 1)), $facet->altitudeAt(new Axial(-1, 7))]);
        self::assertSame(100, $facet->altitudeAt(new Axial(-2, 1)), 'a third along a side');
        self::assertSame(700, $facet->altitudeAt(new Axial(-2, 3)), '-100 × 1/2 + 500 × 1/6 + 2000 × 1/3');
    }

    public function testAHalfRoundsUp(): void
    {
        $middle = new Axial(1, 0);

        self::assertSame(11, new Facet(new Axial(0, 0), 10, new Axial(2, 0), 11, new Axial(0, 1), 0)->altitudeAt($middle));
        self::assertSame(-10, new Facet(new Axial(0, 0), -10, new Axial(2, 0), -11, new Axial(0, 1), 0)->altitudeAt($middle));
    }

    #[DataProvider('placesOutside')]
    public function testNothingIsKnownBeyondTheSides(int $q, int $r): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('The place %d,%d is outside the facet.', $q, $r));

        new Facet(new Axial(0, 0), 300, new Axial(3, 0), 600, new Axial(0, 3), 900)->altitudeAt(new Axial($q, $r));
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function placesOutside(): iterable
    {
        yield 'beyond the first side' => [1, -1];
        yield 'beyond the second' => [2, 2];
        yield 'beyond the third' => [-1, 1];
        yield 'past a corner' => [4, 0];
    }

    public function testTheSmallestFacetHasAnOutsideToo(): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('The place 5,5 is outside the facet.');

        new Facet(new Axial(0, 0), 300, new Axial(0, 1), 600, new Axial(1, 0), 900)->altitudeAt(new Axial(5, 5));
    }

    #[DataProvider('refusedFacets')]
    public function testARefusedFacet(Axial $a, int $altitudeA, Axial $b, int $altitudeB, Axial $c, int $altitudeC, string $message): void
    {
        self::assertSame(1_000_000, new Facet(new Axial(0, 0), 1_000_000, new Axial(1, 0), -1_000_000, new Axial(0, 1), 0)->altitudeAt(new Axial(0, 0)));

        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains($message);

        new Facet($a, $altitudeA, $b, $altitudeB, $c, $altitudeC);
    }

    /**
     * @return iterable<string, array{Axial, int, Axial, int, Axial, int, string}>
     */
    public static function refusedFacets(): iterable
    {
        [$a, $b, $c] = [new Axial(0, 0), new Axial(1, 0), new Axial(0, 1)];
        yield 'in line' => [$a, 0, $b, 0, new Axial(5, 0), 0, 'The places 0,0, 1,0 and 5,0 are in line: choose another facet.'];
        yield 'too high' => [$a, 1_000_001, $b, 0, $c, 0, 'The altitude of a facet must be from -1000000 to 1000000, 1000001 given.'];
        yield 'too low' => [$a, 0, $b, -1_000_001, $c, 0, 'The altitude of a facet'];
        yield 'the third too high' => [$a, 0, $b, 0, $c, 1_000_001, 'The altitude of a facet'];
        yield 'too far' => [$a, 0, $b, 0, new Axial(0, 1025), 0, 'The r of a facet'];
    }

    public function testThePlaceIsNearTheOrigin(): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('The q of a place');

        new Facet(new Axial(0, 0), 0, new Axial(1, 0), 0, new Axial(0, 1), 0)->altitudeAt(new Axial(1025, 0));
    }
}
