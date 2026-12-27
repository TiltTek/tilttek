<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Unit\Infrastructure\Doctrine;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\GameShelfBundle\Infrastructure\Doctrine\Positions;

#[CoversClass(Positions::class)]
final class PositionsTest extends TestCase
{
    /**
     * @return iterable<string, array{array<string, int>, list<string>, array<string, int>}>
     */
    public static function lists(): iterable
    {
        yield 'nothing' => [[], [], []];
        yield 'a first list' => [[], ['a', 'b'], ['a' => 1, 'b' => 2]];
        yield 'no change' => [['a' => 1, 'b' => 2], ['a', 'b'], ['a' => 1, 'b' => 2]];
        yield 'all removed' => [['a' => 1], [], []];
        yield 'one removed in the middle' => [['a' => 1, 'b' => 2, 'c' => 3], ['a', 'c'], ['a' => 1, 'c' => 3]];
        yield 'one added after a gap' => [['a' => 1, 'c' => 7], ['a', 'c', 'd', 'e'], ['a' => 1, 'c' => 7, 'd' => 8, 'e' => 9]];
        yield 'one added after the last was removed' => [['a' => 1, 'c' => 7], ['a', 'd'], ['a' => 1, 'd' => 8]];
        yield 'one moved' => [['a' => 1, 'b' => 4, 'c' => 5], ['b', 'a', 'c'], ['b' => 1, 'a' => 4, 'c' => 5]];
        yield 'kept in another order' => [['c' => 5, 'a' => 1, 'b' => 4], ['a', 'c', 'b'], ['a' => 1, 'c' => 4, 'b' => 5]];
        yield 'one added before what stays' => [['a' => 3, 'b' => 9], ['n', 'a', 'b'], ['n' => 1, 'a' => 2, 'b' => 3]];
        yield 'one added between' => [['a' => 3, 'b' => 9], ['a', 'n', 'b'], ['a' => 1, 'n' => 2, 'b' => 3]];
    }

    /**
     * @param array<string, int> $kept
     * @param list<string>       $order
     * @param array<string, int> $positions
     */
    #[DataProvider('lists')]
    public function testTheOrderIsKeptWithTheFewestChanges(array $kept, array $order, array $positions): void
    {
        self::assertSame($positions, Positions::of($kept, $order));
    }

    public function testAFullShelfThatLosesOneCopyMovesNone(): void
    {
        $kept = array_combine(array_map(static fn (int $number): string => 'box-'.$number, range(1, 5000)), range(1, 5000));
        $left = $kept;
        unset($left['box-2500']);

        self::assertSame($left, Positions::of($kept, array_keys($left)));
    }
}
