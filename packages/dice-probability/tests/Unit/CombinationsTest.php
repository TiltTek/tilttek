<?php

declare(strict_types=1);

namespace Tilttek\DiceProbability\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Dice\Custom\CustomDice;
use Tilttek\Dice\Custom\DieDefinition;
use Tilttek\Dice\Custom\Face;
use Tilttek\Dice\DiceRoller;
use Tilttek\Dice\Expression\Dice;
use Tilttek\Dice\Expression\Pool;
use Tilttek\DiceProbability\Combination;
use Tilttek\DiceProbability\Computation\Combinations;
use Tilttek\DiceProbability\Exception\CannotCompute;
use Tilttek\DiceProbability\Probabilities;
use Tilttek\DiceProbability\Settings;
use Tilttek\DiceProbability\Tests\Unit\Fixture\LoadedDie;

#[CoversClass(Combination::class)]
#[CoversClass(Combinations::class)]
#[CoversClass(Probabilities::class)]
#[CoversClass(CannotCompute::class)]
final class CombinationsTest extends TestCase
{
    public function testWhyASevenIsMoreLikelyThanATwelve(): void
    {
        $twoDice = new DiceRoller()->parse('2d6');
        $probabilities = new Probabilities();

        self::assertSame(['1 6 ×2', '2 5 ×2', '3 4 ×2'], $this->written($probabilities->combinations($twoDice, 7)));
        self::assertSame(['6 6 ×1'], $this->written($probabilities->combinations($twoDice, 12)));
        self::assertSame([], $probabilities->combinations($twoDice, 13));
        self::assertSame(7, $probabilities->combinations($twoDice, 7)[0]->total());
    }

    public function testThreeDiceAndAWeightedFace(): void
    {
        self::assertSame(['1 3 6 ×6', '1 4 5 ×6', '2 2 6 ×3', '2 3 5 ×6', '2 4 4 ×3', '3 3 4 ×3'], $this->written(new Probabilities()->combinations(new DiceRoller()->parse('3d6'), 10)));

        $weighted = new DieDefinition('weighted', new Face('one', 'One', 1), new Face('also-one', 'One again', 1), new Face('two', 'Two', 2));
        $parsed = new DiceRoller(customDice: new CustomDice($weighted))->parse('2d{weighted}');
        self::assertSame(['1 2 ×4'], $this->written(new Probabilities(new CustomDice($weighted))->combinations($parsed, 3)));
        self::assertSame(['1 1 ×4'], $this->written(new Probabilities(new CustomDice($weighted))->combinations($parsed, 2)));
    }

    /**
     * The ways of the combinations behind each total add up to its weight in the distribution.
     */
    #[DataProvider('sets')]
    public function testTheWaysAddUpToTheDistribution(string $expression): void
    {
        $probabilities = new Probabilities();
        $dice = new DiceRoller()->parse($expression);

        foreach ($probabilities->distribution($dice)->weights as $total => $weight) {
            $ways = array_sum(array_map(static fn (Combination $combination): int => (int) (string) $combination->ways, $probabilities->combinations($dice, $total)));

            self::assertSame((string) $weight, (string) $ways, \sprintf('%s totalling %d', $expression, $total));
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function sets(): iterable
    {
        yield 'one die' => ['1d8'];
        yield 'four dice' => ['4d6'];
        yield 'fudge dice' => ['4dF'];
        yield 'rerolled ones' => ['3d6r1'];
        yield 'rerolled below three' => ['2d6r<3'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function notCombined(): iterable
    {
        yield 'a sum' => ['1d6+1'];
        yield 'a selection' => ['4d6kh3'];
        yield 'an explosion' => ['2d6!'];
    }

    #[DataProvider('notCombined')]
    public function testOnlyTheFacesOfOneSetAreCombined(string $expression): void
    {
        $this->expectException(CannotCompute::class);
        $this->expectExceptionMessageIsOrContains('The combinations behind a total are those of one set of dice whose faces add up, such as "2d6" or "3d6r1".');

        new Probabilities()->combinations(new DiceRoller()->parse($expression), 7);
    }

    public function testADieWhoseFacesAreNotKnownIsNotCombined(): void
    {
        $this->expectException(CannotCompute::class);
        $this->expectExceptionMessageIsOrContains('one set of dice whose faces add up');

        new Probabilities()->combinations(new Pool(new Dice(2, new LoadedDie())), 6);
    }

    public function testTooManyCombinationsAreRefused(): void
    {
        $this->expectException(CannotCompute::class);
        $this->expectExceptionMessageIsOrContains('The combinations behind the total would take more than 50 operations to list: ask for fewer dice, or raise the work limit.');

        new Probabilities(settings: new Settings(workLimit: 50))->combinations(new DiceRoller()->parse('4d6'), 14);
    }

    /**
     * Each face tried on the way counts two operations of the budget: its arrangements, then its weight.
     */
    public function testTheWorkOfTheCombinationsIsCountedExactly(): void
    {
        self::assertCount(12, new Probabilities(settings: new Settings(workLimit: 766))->combinations(new DiceRoller()->parse('4d6'), 14));

        $this->expectException(CannotCompute::class);

        new Probabilities(settings: new Settings(workLimit: 765))->combinations(new DiceRoller()->parse('4d6'), 14);
    }

    public function testAnUnknownDieCannotBeCombined(): void
    {
        $this->expectException(CannotCompute::class);
        $this->expectExceptionMessageIsOrContains('An outcome of the expression cannot be rolled');

        new Probabilities()->combinations(new DiceRoller()->parse('2d{nowhere}'), 2);
    }

    public function testSeveralExpressionsAreRefused(): void
    {
        $this->expectException(CannotCompute::class);
        $this->expectExceptionMessageIsOrContains('A distribution is that of one expression; the pool holds 2.');

        new Probabilities()->combinations(new DiceRoller()->parse('2d6, 2d6'), 7);
    }

    /**
     * @param list<Combination> $combinations
     *
     * @return list<string>
     */
    private function written(array $combinations): array
    {
        return array_map(static fn (Combination $combination): string => implode(' ', $combination->faces).' ×'.$combination->ways, $combinations);
    }
}
