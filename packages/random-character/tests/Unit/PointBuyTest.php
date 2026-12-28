<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacter\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\RandomCharacter\Exception\InvalidRules;
use Tilttek\RandomCharacter\PointBuy;

#[CoversClass(PointBuy::class)]
final class PointBuyTest extends TestCase
{
    public function testItSaysWhatValuesCostAndWhatIsLeft(): void
    {
        $pointBuy = new PointBuy(10, [3 => 2, 1 => 0, 5 => 7, 2 => 1, 4 => 4]);

        self::assertSame([1 => 0, 2 => 1, 3 => 2, 4 => 4, 5 => 7], $pointBuy->costs);
        self::assertSame([10, 1, 5], [$pointBuy->budget, $pointBuy->lowest, $pointBuy->highest]);
        self::assertSame([1, 1, 2, 3, null], array_map($pointBuy->step(...), [1, 2, 3, 4, 5]));
        self::assertSame(0, $pointBuy->spent([]));
        self::assertSame(11, $pointBuy->spent(['grit' => 5, 'wits' => 4, 'glow' => 1]));
        self::assertSame(-1, $pointBuy->left(['grit' => 5, 'wits' => 4, 'glow' => 1]));
        self::assertSame(1, $pointBuy->left(['grit' => 5, 'wits' => 3]));
    }

    public function testALowValueMayGivePointsBack(): void
    {
        self::assertSame(5, new PointBuy(1, [-1 => -4, 0 => 0])->left([-1]));
    }

    public function testTheLimitsAreTaken(): void
    {
        self::assertCount(PointBuy::MAX_VALUES, new PointBuy(0, array_fill(1, PointBuy::MAX_VALUES, 0))->costs);
        self::assertSame(-1_000_000, new PointBuy(-1_000_000, [-1_000_000 => -1_000_000, -999_999 => 1_000_000])->lowest);
        self::assertSame(1_000_000, new PointBuy(1_000_000, [999_999 => 0, 1_000_000 => 0])->highest);
    }

    /**
     * @return iterable<string, array{int, array<int, int>, string}>
     */
    public static function refused(): iterable
    {
        $bounds = 'The budget, the values and their costs lie from -1000000 to 1000000.';

        yield 'one value' => [1, [1 => 0], 'The costs give 2 to 64 values.'];
        yield 'too many values' => [1, array_fill(1, 65, 0), 'The costs give 2 to 64 values.'];
        yield 'a gap' => [1, [1 => 0, 2 => 0, 4 => 0], 'The costs skip the value 3.'];
        yield 'a cost that goes down' => [1, [8 => 2, 9 => 1], 'The value 9 costs less than the value 8.'];
        yield 'a budget too high' => [1_000_001, [1 => 0, 2 => 1], $bounds];
        yield 'a budget too low' => [\PHP_INT_MIN, [1 => 0, 2 => 1], $bounds];
        yield 'a value too high' => [1, [1_000_000 => 0, 1_000_001 => 1], $bounds];
        yield 'a value too low' => [1, [-1_000_001 => 0, -1_000_000 => 1], $bounds];
        yield 'a cost too high' => [1, [1 => 0, 2 => 1_000_001], $bounds];
    }

    /**
     * @param array<int, int> $costs
     */
    #[DataProvider('refused')]
    public function testItRefusesAWrongTable(int $budget, array $costs, string $message): void
    {
        $this->expectExceptionObject(InvalidRules::because($message));

        new PointBuy($budget, $costs);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function unknownValues(): iterable
    {
        yield 'below' => [0];
        yield 'above' => [3];
    }

    #[DataProvider('unknownValues')]
    public function testAValueOutsideTheTableIsRefused(int $value): void
    {
        $this->expectExceptionObject(InvalidRules::because(\sprintf('The value %d has no cost: the values go from 1 to 2.', $value)));

        new PointBuy(5, [1 => 0, 2 => 1])->spent([1, $value]);
    }
}
