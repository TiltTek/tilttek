<?php

declare(strict_types=1);

namespace Tilttek\Bingo\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;
use Tilttek\Bingo\BingoGame;
use Tilttek\Bingo\CardDealer;
use Tilttek\Bingo\Exception\InvalidBingo;
use Tilttek\Bingo\Grid;
use Tilttek\Bingo\Square;
use Tilttek\Bingo\SquarePool;
use Tilttek\Bingo\Tests\Unit\Fixture\Games;
use Tilttek\Bingo\WinPatterns;

#[CoversClass(Square::class)]
#[CoversClass(SquarePool::class)]
#[CoversClass(CardDealer::class)]
final class DifficultyTest extends TestCase
{
    /**
     * @return iterable<string, array{array<int, int>, int, array<int, int>}> the squares of the pool by level, those of a
     *                                                                        card, and those of each level on it
     */
    public static function mixes(): iterable
    {
        yield 'no difficulty' => [[0 => 12], 8, [0 => 8]];
        yield 'even shares' => [[1 => 20, 2 => 20, 3 => 20], 24, [1 => 8, 2 => 8, 3 => 8]];
        yield 'the shares of the pool' => [[1 => 30, 5 => 20, 10 => 10], 24, [1 => 12, 5 => 8, 10 => 4]];
        yield 'the cell left goes to the level cut the most' => [[1 => 10, 2 => 20], 8, [1 => 3, 2 => 5]];
        yield 'to the easiest when they are even' => [[1 => 5, 2 => 5], 9, [1 => 5, 2 => 4]];
        yield 'to the easiest, whatever the order of the pool' => [[2 => 5, 1 => 5], 9, [1 => 5, 2 => 4]];
        yield 'to the harder when it was cut the most' => [[1 => 20, 2 => 10], 8, [1 => 5, 2 => 3]];
        yield 'two cells left' => [[1 => 10, 2 => 10, 3 => 10], 8, [1 => 3, 2 => 3, 3 => 2]];
        yield 'a level too rare for the card' => [[1 => 99, 2 => 1], 8, [1 => 8, 2 => 0]];
        yield 'squares without a level beside the others' => [[0 => 6, 4 => 6], 8, [0 => 4, 4 => 4]];
        yield 'the whole pool' => [[1 => 3, 2 => 5], 8, [1 => 3, 2 => 5]];
    }

    /**
     * @param array<int, int> $levels
     * @param array<int, int> $mix
     */
    #[DataProvider('mixes')]
    public function testEachLevelHasItsShareOfThePool(array $levels, int $squares, array $mix): void
    {
        self::assertSame($mix, $this->pool($levels)->mix($squares));
    }

    public function testEveryCardHoldsAsManySquaresOfEachLevel(): void
    {
        $pool = $this->pool([3 => 7, 1 => 11, 2 => 9]);
        $grid = new Grid(5);
        $game = new BingoGame('con', $pool, $grid, WinPatterns::line($grid));
        $dealer = new CardDealer(Games::SECRET);
        $layouts = [];
        $first = [];

        for ($serial = 1; $serial <= 200; ++$serial) {
            $layout = $dealer->layout($game, $serial);
            $squares = array_filter($layout, is_string(...));
            $levels = array_count_values(array_map(static fn (string $id): int => (int) $pool->get($id)->difficulty, $squares));
            ksort($levels);

            self::assertNull($layout[12]);
            self::assertCount(24, array_unique($squares));
            self::assertSame([1 => 10, 2 => 8, 3 => 6], $levels);
            $first[(int) $pool->get((string) $layout[0])->difficulty] = true;
            $layouts[] = CardDealer::fingerprint($layout);
        }

        self::assertCount(200, array_unique($layouts));
        // The levels are mixed over the card, not laid one after the other.
        ksort($first);
        self::assertSame([1, 2, 3], array_keys($first));
    }

    public function testALevelTooRareForTheCardIsLeftOut(): void
    {
        $grid = new Grid(3);
        $game = new BingoGame('con', $this->pool([1 => 99, 2 => 1]), $grid, WinPatterns::line($grid));

        self::assertCount(9, new CardDealer(Games::SECRET)->layout($game, 1));
    }

    public function testAPoolStoredBeforeTheDifficultyDrawsTheSameCards(): void
    {
        $pool = new SquarePool(array_map(static function (Square $square): Square {
            $read = new ReflectionClass(Square::class)->newInstanceWithoutConstructor();

            foreach (['id', 'label', 'trigger'] as $property) {
                new ReflectionProperty(Square::class, $property)->setValue($read, $square->{$property});
            }

            return $read;
        }, Games::pool(12)->squares));
        $grid = new Grid(3);

        self::assertSame(
            ['s12', 's10', 's3', 's11', null, 's1', 's9', 's6', 's4'],
            new CardDealer(Games::SECRET)->layout(new BingoGame('con-2026', $pool, $grid, WinPatterns::line($grid)), 1),
        );
    }

    public function testADifficultyIsOneToTen(): void
    {
        self::assertNull(new Square('a', 'A')->difficulty);
        self::assertSame(1, new Square('a', 'A', difficulty: 1)->difficulty);
        self::assertSame(10, new Square('a', 'A', difficulty: 10)->difficulty);

        foreach ([0, 11] as $difficulty) {
            try {
                new Square('a', 'A', difficulty: $difficulty);
                self::fail('A difficulty out of its bounds was taken.');
            } catch (InvalidBingo $invalidBingo) {
                self::assertSame('The difficulty of the square a is 1 to 10; '.$difficulty.' is not allowed.', $invalidBingo->getMessage());
            }
        }
    }

    public function testAMixIsThatOfACardThePoolFills(): void
    {
        $pool = Games::pool(12);

        self::assertSame([0 => 1], $pool->mix(1));
        self::assertSame([0 => 12], $pool->mix(12));

        foreach ([0, 13] as $squares) {
            try {
                $pool->mix($squares);
                self::fail('A mix of squares the pool does not have was given.');
            } catch (InvalidBingo $invalidBingo) {
                self::assertSame('A card holds 1 to 12 squares of this pool; '.$squares.' is not allowed.', $invalidBingo->getMessage());
            }
        }
    }

    /**
     * @param array<int, int> $levels how many squares by level, 0 for none
     */
    private function pool(array $levels): SquarePool
    {
        $squares = [];

        foreach ($levels as $level => $count) {
            for ($n = 1; $n <= $count; ++$n) {
                $squares[] = new Square('l'.$level.'-'.$n, 'Square', difficulty: 0 === $level ? null : $level);
            }
        }

        return new SquarePool($squares);
    }
}
