<?php

declare(strict_types=1);

namespace Tilttek\DiceProbability\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Dice\DiceRoller;
use Tilttek\Dice\Expression\Comparator;
use Tilttek\Dice\Expression\Comparison;
use Tilttek\DiceProbability\Chance;
use Tilttek\DiceProbability\Estimate;
use Tilttek\DiceProbability\EstimateReason;
use Tilttek\DiceProbability\Event\Count;
use Tilttek\DiceProbability\Exact\Fraction;
use Tilttek\DiceProbability\Probabilities;

#[CoversClass(Chance::class)]
final class ChanceTest extends TestCase
{
    /**
     * A rune deciphered on a 5 or a 6, one try a turn.
     */
    public function testTheChanceOfSucceedingWithinSoManyTurns(): void
    {
        $rune = new Probabilities()->chance(Count::atLeastOne(new Comparison(Comparator::GreaterOrEqual, 5)), new DiceRoller()->parse('1d6'));

        self::assertSame('1/3', (string) $rune->withinTurns(1)->probability->reduced());
        self::assertSame('5/9', (string) $rune->withinTurns(2)->probability->reduced());
        self::assertSame('19/27', (string) $rune->withinTurns(3)->probability->reduced());
        self::assertSame('152/216', (string) $rune->withinTurns(3)->probability);
        self::assertSame('8/27', (string) $rune->withinTurns(3)->probability->complement()->reduced());
        self::assertSame(3, $rune->withinTurns(3)->turns);
        self::assertSame(1, $rune->turns);
        self::assertSame('5/9', (string) $rune->withinTurns(2)->withinTurns(1)->probability->reduced());
        self::assertSame('665/729', (string) $rune->withinTurns(2)->withinTurns(3)->probability->reduced());
        self::assertSame(6, $rune->withinTurns(2)->withinTurns(3)->turns);
        self::assertNull($rune->withinTurns(3)->margin());
        self::assertFalse($rune->withinTurns(3)->isEstimated());
        self::assertTrue($rune->withinTurns(3)->remaining->isZero());
    }

    public function testCertaintyAndImpossibilityStayAsTheyAre(): void
    {
        self::assertTrue(new Chance(Fraction::one())->withinTurns(4)->probability->equals(Fraction::one()));
        self::assertTrue(new Chance(Fraction::zero())->withinTurns(4)->probability->isZero());
    }

    public function testWhatAnExplosionLeftRemainsOnAnyOfTheTurns(): void
    {
        $chance = new Chance(Fraction::of(1, 2), remaining: Fraction::of(1, 6));

        self::assertSame('11/36', (string) $chance->withinTurns(2)->remaining);
        self::assertSame('3/4', (string) $chance->withinTurns(2)->probability->reduced());
    }

    public function testTheMarginOfAnEstimateWidensWithTheTurns(): void
    {
        $estimate = new Estimate(20_000, 7, EstimateReason::TooLarge);
        $chance = new Chance(Fraction::of(1, 3), $estimate);

        self::assertSame($estimate, $chance->withinTurns(3)->estimate);
        self::assertTrue($chance->withinTurns(3)->isEstimated());
        self::assertEqualsWithDelta($estimate->margin(), $chance->margin(), 1e-12);
        self::assertEqualsWithDelta(3 * $estimate->margin(), $chance->withinTurns(3)->margin(), 1e-12);
        self::assertEqualsWithDelta(6 * $estimate->margin(), $chance->withinTurns(2)->withinTurns(3)->margin(), 1e-12);
    }

    public function testATurnCountBelowOneIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('A chance covers one turn or more; 0 is not.');

        new Chance(Fraction::of(1, 3), turns: 0);
    }

    public function testNoChanceIsTakenOverNoTurn(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('A chance covers one turn or more; -1 is not.');

        new Chance(Fraction::of(1, 3), turns: 2)->withinTurns(-1);
    }
}
