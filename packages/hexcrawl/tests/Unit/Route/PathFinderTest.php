<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\Route;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\Offset;
use Tilttek\Grid\Hex\OffsetLayout;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Route\CostMap;
use Tilttek\Hexcrawl\Route\Path;
use Tilttek\Hexcrawl\Route\PathFinder;

#[CoversClass(PathFinder::class)]
#[CoversClass(CostMap::class)]
#[CoversClass(Path::class)]
final class PathFinderTest extends TestCase
{
    private const array VALLEY = [
        ['road', 'road', 'road', 'road', 'road'],
        ['road', 'marsh', 'marsh', 'marsh', 'road'],
        ['rock', 'rock', 'rock', 'rock', 'rock'],
    ];

    public function testTheRoadGoesRoundTheMarshWhenItCostsLess(): void
    {
        $round = $this->path(self::VALLEY, ['road' => 1, 'marsh' => 5], [0, 1], [4, 1]);
        $through = $this->path(self::VALLEY, ['road' => 1, 'marsh' => 1], [0, 1], [4, 1]);

        self::assertSame(['0,1 1,0 2,0 3,0 4,0 4,1', 5], $round);
        self::assertSame(['0,1 1,1 2,1 3,1 4,1', 4], $through);
    }

    public function testBetweenPathsAsCheapTheFirstDirectionWins(): void
    {
        $plain = array_fill(0, 5, array_fill(0, 5, 'plain'));

        self::assertSame(['0,2 1,2 2,2 2,1 3,0', 4], $this->path($plain, ['plain' => 1], [0, 2], [3, 0]));
        self::assertSame(['3,0 2,0 1,0 0,1 0,2', 4], $this->path($plain, ['plain' => 1], [3, 0], [0, 2]));
    }

    public function testNobodyPassesATerrainWithoutACost(): void
    {
        self::assertNull($this->path([['road', 'rock', 'road']], ['road' => 1], [0, 0], [2, 0]));
        self::assertNull($this->path([['road', 'rock']], ['road' => 1], [0, 0], [1, 0]), 'nobody arrives there');
        self::assertSame(['0,0 1,0', 1], $this->path([['rock', 'road']], ['road' => 1], [0, 0], [1, 0]), 'but a party may leave it');
    }

    public function testAPathToTheSamePlaceIsFree(): void
    {
        self::assertSame(['0,0', 0], $this->path([['road', 'road']], ['road' => 3], [0, 0], [0, 0]));
    }

    public function testACostIsPaidWhenWalkingIn(): void
    {
        self::assertSame(['0,0 1,0 2,0', 5], $this->path([['snow', 'road', 'marsh']], ['snow' => 9, 'road' => 1, 'marsh' => 4], [0, 0], [2, 0]));
    }

    public function testATerrainMayBeNamedByANumber(): void
    {
        self::assertSame(['0,0 1,0', 7], $this->path([['5', '5']], ['5' => 7], [0, 0], [1, 0]));
    }

    public function testTheMapAnswersForEachHexagon(): void
    {
        $map = CostMap::fromTerrains(OffsetLayout::OddRows, [['road', 'rock', 'marsh']], ['road' => 1, 'marsh' => 10_000]);

        self::assertSame([1, null, 10_000], [$map->costOf(new Axial(0, 0)), $map->costOf(new Axial(1, 0)), $map->costOf(new Axial(2, 0))]);
        self::assertEquals([[new Axial(2, 0), 10_000], [new Axial(0, 0), 1]], $map->waysFrom(new Axial(1, 0)));
    }

    /**
     * @param array{int, int} $from
     * @param array{int, int} $to
     */
    #[DataProvider('placesOffTheMap')]
    public function testBothPlacesAreOnTheMap(array $from, array $to): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('The hexagon 5,0 is outside the map.');

        $this->path([['road', 'rock']], ['road' => 1], $from, $to);
    }

    /**
     * @return iterable<string, array{array{int, int}, array{int, int}}>
     */
    public static function placesOffTheMap(): iterable
    {
        yield 'start' => [[5, 0], [0, 0]];
        yield 'end' => [[0, 0], [5, 0]];
    }

    #[DataProvider('refusedCosts')]
    public function testARefusedCost(int $cost): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('The cost of the terrain "marsh" must be from 1 to 10000, %d given.', $cost));

        CostMap::fromTerrains(OffsetLayout::OddRows, [['road']], ['road' => 1, 'marsh' => $cost]);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function refusedCosts(): iterable
    {
        yield 'free' => [0];
        yield 'too much' => [10_001];
    }

    public function testRowsOfUnequalLengthAreRefused(): void
    {
        $this->expectException(InvalidMap::class);
        $this->expectExceptionMessageIsOrContains('Row 1 has 1 hexagons, the first row 2.');

        CostMap::fromTerrains(OffsetLayout::OddRows, [['road', 'road'], ['road']], ['road' => 1]);
    }

    /**
     * @param list<list<string>>    $rows
     * @param array<array-key, int> $costs
     * @param array{int, int}       $from  column and row
     * @param array{int, int}       $to
     *
     * @return array{string, int}|null the columns and rows walked through, and the cost
     */
    private function path(array $rows, array $costs, array $from, array $to): ?array
    {
        $layout = OffsetLayout::OddRows;
        $path = PathFinder::cheapest(
            CostMap::fromTerrains($layout, $rows, $costs),
            new Offset(...$from)->toAxial($layout),
            new Offset(...$to)->toAxial($layout),
        );
        if (!$path instanceof Path) {
            return null;
        }

        return [
            implode(' ', array_map(static function (Axial $hex) use ($layout): string {
                $cell = $hex->toOffset($layout);

                return $cell->col.','.$cell->row;
            }, $path->route->hexes)),
            $path->cost,
        ];
    }
}
