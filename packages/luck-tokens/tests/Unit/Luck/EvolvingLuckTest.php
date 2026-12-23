<?php

declare(strict_types=1);

namespace Tilttek\LuckTokens\Tests\Unit\Luck;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LuckTokens\Exception\InvalidTokenRule;
use Tilttek\LuckTokens\Luck\EvolvingLuck;
use Tilttek\LuckTokens\Luck\LuckShift;
use Tilttek\LuckTokens\Luck\LuckZone;
use Tilttek\LuckTokens\Luck\Roll;

#[CoversClass(EvolvingLuck::class)]
#[CoversClass(LuckShift::class)]
#[CoversClass(LuckZone::class)]
#[CoversClass(Roll::class)]
final class EvolvingLuckTest extends TestCase
{
    /**
     * @return iterable<string, array{EvolvingLuck, int, int, list<string>}>
     */
    public static function zones(): iterable
    {
        yield 'a d6 in thirds' => [new EvolvingLuck('thirds'), 1, 6, ['low', 'low', 'middle', 'middle', 'high', 'high']];
        yield 'a d6 moved below zero' => [new EvolvingLuck('thirds'), -5, 0, ['low', 'low', 'middle', 'middle', 'high', 'high']];
        yield 'the ends alone' => [new EvolvingLuck('ends', 0, 100), 1, 4, ['low', 'middle', 'middle', 'high']];
        yield 'a result on each bound' => [new EvolvingLuck('quarters', 25, 75), 0, 4, ['low', 'low', 'middle', 'high', 'high']];
        yield 'two results' => [new EvolvingLuck('thirds'), 0, 1, ['low', 'high']];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('zones')]
    public function testARollFallsInAZoneOfItsRange(EvolvingLuck $luck, int $lowest, int $highest, array $expected): void
    {
        self::assertSame($expected, array_map(static fn (int $result): string => $luck->zoneOf(new Roll($result, $lowest, $highest))->value, range($lowest, $highest)));
    }

    public function testEachZoneAsksForItsOwnChange(): void
    {
        $luck = new EvolvingLuck('streak', 33, 67, 3, -1, -4);

        self::assertEquals(new LuckShift('streak', LuckZone::Low, 3, new Roll(1, 1, 6)), $luck->shiftFor(new Roll(1, 1, 6)));
        self::assertEquals(new LuckShift('streak', LuckZone::Middle, -1, new Roll(3, 1, 6)), $luck->shiftFor(new Roll(3, 1, 6)));
        self::assertEquals(new LuckShift('streak', LuckZone::High, -4, new Roll(6, 1, 6)), $luck->shiftFor(new Roll(6, 1, 6)));
        self::assertSame(['rule' => 'thirds', 'low_to' => 33, 'high_from' => 67, 'low' => -1, 'middle' => 0, 'high' => 1], new EvolvingLuck('thirds')->toArray());
    }

    public function testTheLimitsAreTaken(): void
    {
        self::assertSame(100, new EvolvingLuck(str_repeat('a', 64), 99, 100, 100, -100, 100)->low);
        self::assertSame(-100, new LuckShift('a', LuckZone::Low, -100, new Roll(-1_000_000_000, -1_000_000_000, 1_000_000_000))->asked);
        self::assertSame(100, new LuckShift('a', LuckZone::Low, 100, new Roll(1_000_000_000, -1_000_000_000, 1_000_000_000))->asked);
        self::assertSame(LuckZone::High, new EvolvingLuck('a')->zoneOf(new Roll(1_000_000_000, -1_000_000_000, 1_000_000_000)));
    }

    /**
     * @return iterable<string, array{Closure(): mixed, string}>
     */
    public static function refused(): iterable
    {
        yield 'a rule without a name' => [static fn (): EvolvingLuck => new EvolvingLuck(''), 'The name of a luck rule is 1 to 64 characters among a-z, 0-9 and inner "-"; "" is not.'];
        yield 'a rule of upper case' => [static fn (): EvolvingLuck => new EvolvingLuck('aThirds'), '"aThirds" is not.'];
        yield 'a rule with a new line' => [static fn (): EvolvingLuck => new EvolvingLuck("thirds\n"), 'The name of a luck rule'];
        yield 'a rule too long, quoted short' => [static fn (): EvolvingLuck => new EvolvingLuck(str_repeat('é', 65)), '"'.str_repeat('é', 32).'" is not.'];
        yield 'zones that meet' => [static fn (): EvolvingLuck => new EvolvingLuck('r', 50, 50), 'The luck rule "r" has its low zone end before its high zone starts, both from 0 to 100 percent; not 50 and 50.'];
        yield 'a low zone below the range' => [static fn (): EvolvingLuck => new EvolvingLuck('r', -1, 50), 'not -1 and 50.'];
        yield 'a high zone above the range' => [static fn (): EvolvingLuck => new EvolvingLuck('r', 50, 101), 'not 50 and 101.'];
        yield 'a low change too large' => [static fn (): EvolvingLuck => new EvolvingLuck('r', low: -101), 'A zone of the luck rule "r" gives or takes 100 tokens at most; not -101.'];
        yield 'a middle change too large' => [static fn (): EvolvingLuck => new EvolvingLuck('r', middle: 101), 'at most; not 101.'];
        yield 'a high change too large' => [static fn (): EvolvingLuck => new EvolvingLuck('r', high: 101), 'at most; not 101.'];
        yield 'a roll of one result' => [static fn (): Roll => new Roll(1, 1, 1), 'A roll gives from a lowest to a higher result, within 1000000000 of zero; not 1 to 1.'];
        yield 'a roll too low' => [static fn (): Roll => new Roll(1, -1_000_000_001, 1), 'not -1000000001 to 1.'];
        yield 'a roll too high' => [static fn (): Roll => new Roll(1, 1, 1_000_000_001), 'not 1 to 1000000001.'];
        yield 'a result under the range' => [static fn (): Roll => new Roll(0, 1, 6), 'The result of this roll is 1 to 6; not 0.'];
        yield 'a result over the range' => [static fn (): Roll => new Roll(7, 1, 6), 'The result of this roll is 1 to 6; not 7.'];
        yield 'a change without a rule' => [static fn (): LuckShift => new LuckShift('', LuckZone::Low, 1, new Roll(1, 1, 6)), 'The name of a luck rule'];
        yield 'a change asked too large' => [static fn (): LuckShift => new LuckShift('r', LuckZone::Low, 101, new Roll(1, 1, 6)), 'A roll asks for 100 tokens at most, given or taken; not 101.'];
        yield 'a change taken too large' => [static fn (): LuckShift => new LuckShift('r', LuckZone::Low, -101, new Roll(1, 1, 6)), 'given or taken; not -101.'];

        $values = ['rule' => 'thirds', 'zone' => 'low', 'asked' => -1, 'result' => 1, 'lowest' => 1, 'highest' => 6];
        $fields = 'The luck of a ledger entry has the fields rule, zone, asked, result, lowest, highest: a text, a zone and integers.';

        foreach (array_keys($values) as $field) {
            yield 'no '.$field => [static fn (): LuckShift => LuckShift::fromArray(array_diff_key($values, [$field => true])), $fields];
            yield $field.' of another type' => [static fn (): LuckShift => LuckShift::fromArray([...$values, $field => 1.5]), $fields];
        }

        yield 'a zone not known' => [static fn (): LuckShift => LuckShift::fromArray([...$values, 'zone' => 'top']), $fields];
        yield 'a field more' => [static fn (): LuckShift => LuckShift::fromArray([...$values, 'extra' => 1]), $fields];
    }

    public function testAShiftReadsBackAsItWasWritten(): void
    {
        $shift = new LuckShift('thirds', LuckZone::High, 1, new Roll(18, 1, 20));

        self::assertEquals($shift, LuckShift::fromArray($shift->toArray()));
    }

    /**
     * @param Closure(): mixed $build
     */
    #[DataProvider('refused')]
    public function testWhatIsNotLuckIsRefused(Closure $build, string $message): void
    {
        $this->expectException(InvalidTokenRule::class);
        $this->expectExceptionMessageIsOrContains($message);

        $build();
    }
}
