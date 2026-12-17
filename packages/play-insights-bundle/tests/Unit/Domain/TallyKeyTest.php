<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Tests\Unit\Domain;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\PlayInsightsBundle\Domain\Exception\InvalidTally;
use Tilttek\PlayInsightsBundle\Domain\StepOutcome;
use Tilttek\PlayInsightsBundle\Domain\Tally;
use Tilttek\PlayInsightsBundle\Domain\TallyKey;
use Tilttek\PlayInsightsBundle\Domain\TallyKind;

#[CoversClass(TallyKey::class)]
#[CoversClass(Tally::class)]
#[CoversClass(InvalidTally::class)]
final class TallyKeyTest extends TestCase
{
    public function testAQuestStepKeepsItsQuestStepAndOutcome(): void
    {
        $key = TallyKey::questStep('dragon-hunt', 'find_lair', StepOutcome::Failed);

        self::assertSame([TallyKind::QuestStep, 'dragon-hunt', 'find_lair', StepOutcome::Failed, 'failed'], [$key->kind, $key->name, $key->part, $key->outcome, $key->outcomeColumn()]);
    }

    public function testABadgeADieAndALevel(): void
    {
        $badge = TallyKey::badge('first.blood');
        $die = TallyKey::die('d%');
        $level = TallyKey::level('warrior', 1);

        self::assertSame([TallyKind::Badge, 'first.blood', '', null, ''], [$badge->kind, $badge->name, $badge->part, $badge->outcome, $badge->outcomeColumn()]);
        self::assertSame([TallyKind::Die, 'd%', ''], [$die->kind, $die->name, $die->part]);
        self::assertSame([TallyKind::Level, 'warrior', '1'], [$level->kind, $level->name, $level->part]);
    }

    public function testTheColumnsGiveTheKeyBack(): void
    {
        self::assertEquals(TallyKey::questStep('q', 's', StepOutcome::Succeeded), TallyKey::fromColumns(TallyKind::QuestStep, 'q', 's', 'succeeded'));
        self::assertEquals(TallyKey::level('t', 12), TallyKey::fromColumns(TallyKind::Level, 't', '12', ''));
        self::assertEquals(TallyKey::badge('b'), TallyKey::fromColumns(TallyKind::Badge, 'b', '', ''));
        self::assertEquals(TallyKey::die('d20'), TallyKey::fromColumns(TallyKind::Die, 'd20', '', ''));
    }

    public function testANameOfSixtyFourCharactersIsACode(): void
    {
        self::assertSame(64, \strlen(TallyKey::badge(str_repeat('xy', 32))->name));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function notCodes(): iterable
    {
        yield 'empty' => [''];
        yield 'too long' => [str_repeat('xy', 32).'c'];
        yield 'an address' => ['ann@example.com'];
        yield 'a space' => ['first blood'];
        yield 'a leading dash' => ['-badge'];
        yield 'a new line' => ["badge\n"];
        yield 'a UUID' => ['0190f5c2-7b1e-7c3a-9d4e-1f2a3b4c5d6e'];
        yield 'a UUID inside' => ['quest-0190f5c27b1e7c3a9d4e1f2a3b4c5d6e'];
        yield 'a ULID' => ['01JF3Q8Z4K6M2N5P7R9S1T3V5W'];
        yield 'sixteen hexadecimal digits' => ['s-00ff00ff00ff00ff'];
        yield 'ten decimal digits' => ['member4815162342'];
    }

    #[DataProvider('notCodes')]
    public function testANameThatIsNotACodeIsRefused(string $name): void
    {
        $this->expectException(InvalidTally::class);
        $this->expectExceptionMessageMatches('/^Invalid play count: the name ".*" (is not a code of 1 to 64|looks like an identifier)/s');

        TallyKey::badge($name);
    }

    public function testAPartThatIsNotACodeIsRefused(): void
    {
        $this->expectExceptionObject(InvalidTally::because('the part "player 7" is not a code of 1 to 64 letters, digits, dots, dashes, underscores or %'));

        TallyKey::questStep('quest', 'player 7', StepOutcome::Started);
    }

    public function testAnIdentifierIsRefusedWithItsReason(): void
    {
        $this->expectExceptionObject(InvalidTally::because('the part "4815162342" looks like an identifier, which a count never keeps'));

        TallyKey::questStep('quest', '4815162342', StepOutcome::Started);
    }

    public function testNineDigitsAndFifteenHexadecimalDigitsAreCodes(): void
    {
        self::assertSame('481516234', TallyKey::die('481516234')->name);
        self::assertSame('00ff00ff00ff00f', TallyKey::die('00ff00ff00ff00f')->name);
        self::assertSame('01JF3Q8Z4K6M2N5P7R9S1T3V5', TallyKey::die('01JF3Q8Z4K6M2N5P7R9S1T3V5')->name);
    }

    public function testAStepIsNeverEmpty(): void
    {
        $this->expectExceptionObject(InvalidTally::because('the step is empty'));

        TallyKey::questStep('quest', '', StepOutcome::Started);
    }

    public function testALevelStartsAtOne(): void
    {
        $this->expectExceptionObject(InvalidTally::because('a level is 1 or more, not 0'));

        TallyKey::level('track', 0);
    }

    public function testATallyCountsFromZeroOnADay(): void
    {
        $tally = new Tally(TallyKey::badge('b'), '2026-12-17', 0);

        self::assertSame(['2026-12-17', 0], [$tally->day, $tally->count]);
    }

    public function testATallyIsNeverNegative(): void
    {
        $this->expectExceptionObject(InvalidTally::because('a count is never negative, -1 is'));

        new Tally(TallyKey::badge('b'), '2026-12-17', -1);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function notDays(): iterable
    {
        yield 'a moment' => ['2026-12-17 10:00'];
        yield 'a prefix' => ['x2026-12-17'];
        yield 'a new line' => ["2026-12-17\n"];
        yield 'short' => ['2026-12-7'];
    }

    #[DataProvider('notDays')]
    public function testADayIsWrittenYearMonthDay(string $day): void
    {
        $this->expectExceptionObject(InvalidTally::because(\sprintf('"%s" is not a day written Y-m-d', $day)));

        new Tally(TallyKey::badge('b'), $day, 1);
    }
}
