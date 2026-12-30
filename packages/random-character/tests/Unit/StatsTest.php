<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacter\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Dice\DiceRoller;
use Tilttek\RandomCharacter\Exception\InvalidRules;
use Tilttek\RandomCharacter\Internal\Check;
use Tilttek\RandomCharacter\PointBuy;
use Tilttek\RandomCharacter\StatMethod;
use Tilttek\RandomCharacter\Stats;

#[CoversClass(Stats::class)]
#[CoversClass(StatMethod::class)]
#[CoversClass(Check::class)]
#[UsesClass(PointBuy::class)]
#[CoversClass(InvalidRules::class)]
final class StatsTest extends TestCase
{
    public function testARolledMethodKeepsTheCanonicalRoll(): void
    {
        $stats = new Stats(StatMethod::Each, ['str', 'dex'], '4D6KH3');

        self::assertSame('4d6kh3', $stats->roll);
        self::assertSame(['str', 'dex'], $stats->attributes);
        self::assertSame([], $stats->values);
        self::assertSame(StatMethod::Each, $stats->method);
        self::assertSame('4d6kh3', new DiceRoller()->write($stats->pool()));
    }

    public function testAFixedArrayHasNoRoll(): void
    {
        $stats = new Stats(StatMethod::Array, ['str', 'dex'], values: [15, -1_000_000]);

        self::assertNull($stats->roll);
        self::assertSame([15, -1_000_000], $stats->values);

        $this->expectExceptionObject(InvalidRules::because('The stats of a fixed array have no roll.'));
        $stats->pool();
    }

    public function testBoughtValuesHaveABudgetAndNoRoll(): void
    {
        $pointBuy = new PointBuy(2, [1 => 1, 2 => 2]);
        $stats = new Stats(StatMethod::PointBuy, ['str', 'dex'], pointBuy: $pointBuy);

        self::assertNull($stats->roll);
        self::assertSame($pointBuy, $stats->budget());

        $this->expectExceptionObject(InvalidRules::because('The stats bought with points have no roll.'));
        $stats->pool();
    }

    public function testRolledStatsHaveNoBudget(): void
    {
        $this->expectExceptionObject(InvalidRules::because('The stats of the method "each" have no budget.'));

        new Stats(StatMethod::Each, ['str'], '3d6')->budget();
    }

    public function testRolledMethodsTakeAMinimumTotal(): void
    {
        self::assertNull(new Stats(StatMethod::Each, ['str'], '3d6')->minimumTotal);
        self::assertSame(32_000_000, new Stats(StatMethod::Each, ['str'], '3d6', minimumTotal: 32_000_000)->minimumTotal);
        self::assertSame(-32_000_000, new Stats(StatMethod::RolledArray, ['str'], '3d6', minimumTotal: -32_000_000)->minimumTotal);
    }

    /**
     * @return iterable<string, array{callable(): Stats, string}>
     */
    public static function refusedTotalsAndBudgets(): iterable
    {
        $pointBuy = new PointBuy(1, [1 => 1, 2 => 2]);
        $purchase = 'The stats bought with points have a budget and costs, no roll and no fixed values.';

        yield 'a minimum for an array' => [static fn (): Stats => new Stats(StatMethod::Array, ['str'], values: [3], minimumTotal: 1), 'The stats of the method "array" have no minimum total: only rolled ones do.'];
        yield 'a minimum for points' => [static fn (): Stats => new Stats(StatMethod::PointBuy, ['str'], minimumTotal: 1, pointBuy: $pointBuy), 'The stats of the method "point-buy" have no minimum total: only rolled ones do.'];
        yield 'a minimum too high' => [static fn (): Stats => new Stats(StatMethod::Each, ['str'], '3d6', minimumTotal: 32_000_001), 'The minimum total of the stats lies from -32000000 to 32000000.'];
        yield 'a minimum too low' => [static fn (): Stats => new Stats(StatMethod::Each, ['str'], '3d6', minimumTotal: -32_000_001), 'The minimum total of the stats lies from -32000000 to 32000000.'];
        yield 'a budget for an array' => [static fn (): Stats => new Stats(StatMethod::Array, ['str'], values: [3], pointBuy: $pointBuy), 'The stats of the method "array" have no budget.'];
        yield 'points without a budget' => [static fn (): Stats => new Stats(StatMethod::PointBuy, ['str']), $purchase];
        yield 'points with a roll' => [static fn (): Stats => new Stats(StatMethod::PointBuy, ['str'], '3d6', pointBuy: $pointBuy), $purchase];
        yield 'points with values' => [static fn (): Stats => new Stats(StatMethod::PointBuy, ['str'], values: [3], pointBuy: $pointBuy), $purchase];
        yield 'a budget too small' => [static fn (): Stats => new Stats(StatMethod::PointBuy, ['str', 'dex'], pointBuy: $pointBuy), 'The budget of 1 does not pay the lowest value, 1, for each attribute.'];
    }

    /**
     * @param callable(): Stats $build
     */
    #[DataProvider('refusedTotalsAndBudgets')]
    public function testRefusesWrongTotalsAndBudgets(callable $build, string $message): void
    {
        $this->expectExceptionObject(InvalidRules::because($message));

        $build();
    }

    public function testTheLargestValuesAreTaken(): void
    {
        self::assertSame([1_000_000], new Stats(StatMethod::Array, ['str'], values: [1_000_000])->values);
        self::assertCount(Stats::MAX_ATTRIBUTES, new Stats(StatMethod::Each, array_map(static fn (int $i): string => 'a'.$i, range(1, Stats::MAX_ATTRIBUTES)), '1d6')->attributes);
    }

    /**
     * @return iterable<string, array{StatMethod, list<string>, ?string, list<int>, non-empty-string}>
     */
    public static function refused(): iterable
    {
        yield 'no attribute' => [StatMethod::Each, [], '1d6', [], 'The stats fill 1 to 32 attributes.'];
        yield 'too many attributes' => [StatMethod::Each, array_map(static fn (int $i): string => 'a'.$i, range(1, 33)), '1d6', [], 'The stats fill 1 to 32 attributes.'];
        yield 'a wrong key' => [StatMethod::Each, ['Str'], '1d6', [], 'The key of an attribute "Str" must be 1 to 96 lowercase letters, digits, "_", "-" or single dots between them.'];
        yield 'an attribute twice' => [StatMethod::Each, ['str', 'str'], '1d6', [], 'The stats name each attribute once.'];
        yield 'each without roll' => [StatMethod::Each, ['str'], null, [], 'The stats rolled by the method "each" have a roll and no fixed values.'];
        yield 'rolled with values' => [StatMethod::RolledArray, ['str'], '1d6', [3], 'The stats rolled by the method "rolled-array" have a roll and no fixed values.'];
        yield 'a wrong roll' => [StatMethod::Each, ['str'], '1d', [], 'The roll "1d" of the stats cannot be read: '];
        yield 'array with roll' => [StatMethod::Array, ['str'], '1d6', [3], 'The stats of a fixed array have no roll, and one value per attribute.'];
        yield 'array too short' => [StatMethod::Array, ['str', 'dex'], null, [3], 'The stats of a fixed array have no roll, and one value per attribute.'];
        yield 'array too long' => [StatMethod::Array, ['str'], null, [3, 4], 'The stats of a fixed array have no roll, and one value per attribute.'];
        yield 'a value too high' => [StatMethod::Array, ['str'], null, [1_000_001], 'A value of the stats lies from -1000000 to 1000000.'];
        yield 'a value too low' => [StatMethod::Array, ['str'], null, [-1_000_001], 'A value of the stats lies from -1000000 to 1000000.'];
    }

    /**
     * @param list<string>     $attributes
     * @param list<int>        $values
     * @param non-empty-string $message
     */
    #[DataProvider('refused')]
    public function testRefusesWrongStats(StatMethod $method, array $attributes, ?string $roll, array $values, string $message): void
    {
        try {
            new Stats($method, $attributes, $roll, $values);
            self::fail('The stats are refused.');
        } catch (InvalidRules $invalidRules) {
            self::assertStringStartsWith($message, $invalidRules->getMessage());
        }
    }
}
