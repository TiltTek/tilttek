<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\Border;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Hexcrawl\Border\Border;
use Tilttek\Hexcrawl\Border\BorderCrossing;
use Tilttek\Hexcrawl\Border\Side;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Plane;

#[CoversClass(Border::class)]
#[CoversClass(BorderCrossing::class)]
#[CoversClass(Side::class)]
#[CoversClass(Plane::class)]
final class BorderTest extends TestCase
{
    public function testStonesInTheWrongOrderCross(): void
    {
        self::assertEquals([new BorderCrossing(0, 2, new Axial(2, 2))], $this->border([0, 0], [4, 4], [0, 4], [4, 0])->crossings());
        self::assertSame([], $this->border([0, 0], [4, 0], [4, 4], [0, 4])->crossings());
        self::assertSame([], $this->border([0, 0], [4, 0], [4, 4], [0, 4], [0, 0])->crossings(), 'closed by its first stone');
    }

    public function testTheLastSideCrossesToo(): void
    {
        self::assertEquals([new BorderCrossing(1, 3, new Axial(2, 2))], $this->border([4, 0], [0, 0], [4, 4], [0, 4])->crossings());
    }

    /**
     * @param list<array{int, int}>         $stones
     * @param list<array{int, int, string}> $expected
     */
    #[DataProvider('meetings')]
    public function testWhereABorderMeetsItself(array $stones, array $expected): void
    {
        self::assertSame($expected, array_map(
            static fn (BorderCrossing $crossing): array => [$crossing->first, $crossing->second, $crossing->hex->key()],
            $this->border(...$stones)->crossings(),
        ));
    }

    /**
     * @return iterable<string, array{list<array{int, int}>, list<array{int, int, string}>}>
     */
    public static function meetings(): iterable
    {
        yield 'nearest the start of the first side' => [[[0, 0], [10, 0], [10, 5], [1, -2], [3, 4]], [[0, 2, '4,0'], [0, 3, '2,0']]];
        yield 'an uneven crossing, off the origin' => [[[-7, 3], [5, -2], [6, 6], [-3, -6]], [[0, 2, '1,0']]];
        yield 'the same, walked the other way' => [[[-3, -6], [6, 6], [5, -2], [-7, 3]], [[0, 2, '1,0']]];
        yield 'the start of a side touches a later one' => [[[2, 0], [2, 4], [6, 4], [6, 0], [0, 0], [0, 4]], [[0, 3, '2,0'], [3, 5, '2,0']]];
        yield 'the end of a side touches a later one' => [[[2, 4], [2, 0], [-3, 2], [-3, 0], [6, 0], [6, 4]], [[0, 3, '2,0'], [1, 3, '2,0']]];
        yield 'a later side starts on an earlier one' => [[[0, 0], [6, 0], [6, 6], [3, 0], [0, 6]], [[0, 2, '3,0'], [0, 3, '3,0']]];
        yield 'a stone used twice' => [[[0, 0], [2, 0], [2, 2], [0, 0], [-2, 0], [-2, -2]], [[0, 2, '0,0'], [0, 3, '0,0'], [2, 5, '0,0'], [3, 5, '0,0']]];
        yield 'two sides that overlap' => [[[0, 0], [6, 0], [6, 2], [8, 0], [3, 0], [3, 5]], [[0, 3, '6,0'], [0, 4, '3,0'], [1, 3, '6,0']]];
        yield 'two sides that overlap from the same stone' => [[[0, 0], [3, 0], [3, 3], [0, 0], [6, 0], [6, -3]], [[0, 2, '0,0'], [0, 3, '0,0'], [1, 3, '3,0'], [2, 5, '0,0'], [3, 5, '0,0']]];
        yield 'in line but apart' => [[[0, 0], [2, 0], [3, 3], [4, 0], [6, 0], [3, 6]], []];
        yield 'a side whose line cuts another, short of it' => [[[0, 0], [9, 0], [9, 9], [4, 5], [4, 2]], []];
        yield 'both ends just beyond a side, the other across its line' => [[[0, 0], [-2, -2], [4, -6], [1, 0], [0, 1]], []];
    }

    public function testASideThatStopsJustShortOfAnotherDoesNotCrossIt(): void
    {
        // The first pair lies on one side of the second, a hexagon away, while its line cuts it in the middle.
        [$a, $b, $c, $d] = [[0, 0], [-2, -2], [1, 0], [0, 1]];
        foreach ([[$a, $b, $c, $d], [$b, $a, $c, $d], [$a, $b, $d, $c], [$b, $a, $d, $c], [$c, $d, $a, $b], [$d, $c, $a, $b], [$c, $d, $b, $a], [$d, $c, $b, $a]] as $index => $stones) {
            $firsts = array_map(static fn (BorderCrossing $crossing): int => $crossing->first, $this->border(...$stones)->crossings());

            self::assertNotContains(0, $firsts, (string) $index);
        }
    }

    public function testAPlaceAHexagonFromASideOfATriangle(): void
    {
        foreach ([[[0, 0], [2, 3], [-5, 3]], [[-5, 3], [2, 3], [0, 0]]] as $stones) {
            self::assertSame(Side::Inside, $this->border(...$stones)->sideOf(new Axial(1, 2)));
            self::assertSame(Side::Outside, $this->border(...$stones)->sideOf(new Axial(1, 1)));
        }
    }

    #[DataProvider('places')]
    public function testWhereAPlaceLies(int $q, int $r, Side $side): void
    {
        $stones = [[0, 0], [4, -2], [8, 0], [8, 6], [4, 2], [0, 6]];

        self::assertSame($side, $this->border(...$stones)->sideOf(new Axial($q, $r)));
        self::assertSame($side, $this->border(...array_reverse($stones))->sideOf(new Axial($q, $r)), 'whichever way the stones go');
    }

    /**
     * @return iterable<string, array{int, int, Side}>
     */
    public static function places(): iterable
    {
        yield 'inside, its row through two stones' => [4, 0, Side::Inside];
        yield 'inside, its row through the dent' => [1, 2, Side::Inside];
        yield 'inside the left horn' => [1, 4, Side::Inside];
        yield 'inside the right horn' => [7, 4, Side::Inside];
        yield 'between the horns' => [4, 4, Side::Outside];
        yield 'on a stone' => [4, 2, Side::OnBorder];
        yield 'on a side' => [0, 3, Side::OnBorder];
        yield 'on a slanted side' => [2, -1, Side::OnBorder];
        yield 'left, its row through two stones' => [-1, 0, Side::Outside];
        yield 'left, its row through the top' => [0, -2, Side::Outside];
        yield 'left, its row through the horns' => [-3, 6, Side::Outside];
        yield 'left' => [-2, 3, Side::Outside];
        yield 'right' => [9, 3, Side::Outside];
        yield 'on the line of a side, past its end' => [0, 7, Side::Outside];
        yield 'on the line of a side, before its start' => [0, -1, Side::Outside];
    }

    public function testThreeStonesAtLeastAndNoneTwiceInARow(): void
    {
        self::assertCount(3, $this->border([0, 0], [1, 0], [0, 1], [0, 0])->stones);

        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('Stone 1 of the border, 1,0, is on the hexagon of the next one.');

        $this->border([0, 0], [1, 0], [1, 0], [0, 1]);
    }

    /**
     * @param list<array{int, int}> $stones
     */
    #[DataProvider('refusedStones')]
    public function testRefusedStones(array $stones, string $message): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains($message);

        $this->border(...$stones);
    }

    /**
     * @return iterable<string, array{list<array{int, int}>, string}>
     */
    public static function refusedStones(): iterable
    {
        yield 'none' => [[], 'The stones of a border must be from 3 to 1000, 0 given.'];
        yield 'one' => [[[0, 0]], ', 1 given.'];
        yield 'one, closed' => [[[0, 0], [0, 0]], ', 1 given.'];
        yield 'two, closed' => [[[0, 0], [1, 0], [0, 0]], ', 2 given.'];
        yield 'closed twice' => [[[0, 0], [1, 0], [0, 1], [0, 0], [0, 0]], 'Stone 3 of the border, 0,0,'];
        yield 'too many' => [array_map(static fn (int $q): array => [$q, 0], range(0, 1000)), ', 1001 given.'];
        yield 'too far' => [[[0, 0], [1, 0], [0, 1025]], 'The r of a border'];
    }

    public function testAThousandStonesAreAllowed(): void
    {
        $stones = array_map(static fn (int $q): array => [$q, $q % 2], range(0, 999));

        self::assertCount(1000, $this->border(...$stones)->stones);
    }

    public function testThePlaceIsNearTheOrigin(): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('The q of a place');

        $this->border([0, 0], [1, 0], [0, 1])->sideOf(new Axial(1025, 0));
    }

    /**
     * @param array{int, int} ...$stones
     */
    private function border(array ...$stones): Border
    {
        return new Border(array_map(static fn (array $stone): Axial => new Axial(...$stone), array_values($stones)));
    }
}
