<?php

declare(strict_types=1);

namespace Tilttek\Travel\Tests\Unit\Map;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tilttek\Travel\Exception\InvalidTravel;
use Tilttek\Travel\Map\Crossing;
use Tilttek\Travel\Map\MapPoint;
use Tilttek\Travel\Map\Stroke;
use Tilttek\Travel\Map\WrappedMap;

#[CoversClass(WrappedMap::class)]
#[CoversClass(Crossing::class)]
#[CoversClass(Stroke::class)]
final class WrappedMapTest extends TestCase
{
    public function testAVoyageOverTheEdgeIsOneLegDrawnAsTwoStrokes(): void
    {
        $map = new WrappedMap(-180_000, 180_000);
        $crossing = $map->crossing(new MapPoint(179_000, 0), new MapPoint(-179_000, 0));

        self::assertSame(360_000, $map->width);
        self::assertSame(2_000, $crossing->metres);
        self::assertSame(['179000,0 > 180000,0', '-180000,0 > -179000,0'], $this->drawn($crossing));

        $leg = $crossing->leg('sea');

        self::assertSame('sea', $leg->terrain);
        self::assertSame(2_000, $leg->metres);
    }

    /**
     * On a map from 100 to 1 100: the two places, the metres and the strokes.
     *
     * @param array{int, int} $from
     * @param array{int, int} $to
     * @param list<string>    $strokes
     */
    #[TestWith([[200, 0], [500, 400], 500, ['200,0 > 500,400']])]
    #[TestWith([[1_000, 0], [200, 100], 224, ['1000,0 > 1100,50', '100,50 > 200,100']])]
    #[TestWith([[200, 100], [1_000, 0], 224, ['200,100 > 100,50', '1100,50 > 1000,0']])]
    #[TestWith([[1_000, 0], [200, 50], 206, ['1000,0 > 1100,25', '100,25 > 200,50']])]
    #[TestWith([[1_000, 0], [300, 400], 500, ['1000,0 > 1100,133', '100,133 > 300,400']])]
    #[TestWith([[900, 0], [200, 400], 500, ['900,0 > 1100,267', '100,267 > 200,400']])]
    #[TestWith([[200, 0], [700, 0], 500, ['200,0 > 700,0']])]
    #[TestWith([[700, 0], [200, 0], 500, ['700,0 > 200,0']])]
    #[TestWith([[200, 0], [701, 0], 499, ['200,0 > 100,0', '1100,0 > 701,0']])]
    #[TestWith([[701, 0], [200, 0], 499, ['701,0 > 1100,0', '100,0 > 200,0']])]
    public function testTheShortestWayIsTaken(array $from, array $to, int $metres, array $strokes): void
    {
        $crossing = new WrappedMap(100, 1_100)->crossing(new MapPoint(...$from), new MapPoint(...$to));

        self::assertSame($metres, $crossing->metres);
        self::assertSame($strokes, $this->drawn($crossing));
    }

    /**
     * @param array{int, int} $from
     * @param array{int, int} $to
     * @param list<string>    $strokes
     */
    #[TestWith([[1_000, 0], [100, 50], ['1000,0 > 1100,50']])]
    #[TestWith([[1_000, 0], [1_100, 50], ['1000,0 > 1100,50']])]
    #[TestWith([[100, 50], [1_000, 0], ['1100,50 > 1000,0']])]
    #[TestWith([[100, 50], [200, 0], ['100,50 > 200,0']])]
    public function testAPlaceOnTheEdgeLeavesNoDotOnTheOtherSide(array $from, array $to, array $strokes): void
    {
        self::assertSame($strokes, $this->drawn(new WrappedMap(100, 1_100)->crossing(new MapPoint(...$from), new MapPoint(...$to))));
    }

    #[TestWith([100, 100])]
    #[TestWith([1_099, 1_099])]
    #[TestWith([1_100, 100])]
    #[TestWith([1_101, 101])]
    #[TestWith([99, 1_099])]
    #[TestWith([-900, 100])]
    #[TestWith([-2_901, 1_099])]
    #[TestWith([3_150, 150])]
    public function testAPointOffAnEdgeComesBackByTheOther(int $east, int $shown): void
    {
        self::assertTrue(new WrappedMap(100, 1_100)->place(new MapPoint($east, -7))->equals(new MapPoint($shown, -7)));
    }

    public function testBothEdgesAreOnePlace(): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIs('A crossing joins two different places.');

        new WrappedMap(100, 1_100)->crossing(new MapPoint(1_100, 5), new MapPoint(100, 5));
    }

    public function testAMapIsAMetreToAWorldWide(): void
    {
        self::assertSame(1, new WrappedMap(0, 1)->width);
        self::assertSame(40_000_000, new WrappedMap(-20_000_000, 20_000_000)->width);
    }

    #[TestWith([5, 5, 'The east edge of a map is 1 to 40000000 metres east of its west edge, not 0.'])]
    #[TestWith([-1, 40_000_000, 'The east edge of a map is 1 to 40000000 metres east of its west edge, not 40000001.'])]
    #[TestWith([-40_000_001, -40_000_000, 'The west edge of a map is -40000000 to 40000000, not -40000001.'])]
    #[TestWith([40_000_000, 40_000_001, 'The east edge of a map is -40000000 to 40000000, not 40000001.'])]
    public function testEdgesOutOfOrderOrOfBoundsAreRefused(int $west, int $east, string $message): void
    {
        $this->expectException(InvalidTravel::class);
        $this->expectExceptionMessageIs($message);

        new WrappedMap($west, $east);
    }

    /**
     * @return list<string>
     */
    private function drawn(Crossing $crossing): array
    {
        return array_map(
            static fn (Stroke $stroke): string => \sprintf('%d,%d > %d,%d', $stroke->from->east, $stroke->from->north, $stroke->to->east, $stroke->to->north),
            $crossing->strokes,
        );
    }
}
