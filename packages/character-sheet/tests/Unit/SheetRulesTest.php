<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\CharacterSheet\Exception\InvalidFormula;
use Tilttek\CharacterSheet\Exception\InvalidSheet;
use Tilttek\CharacterSheet\Formula;
use Tilttek\CharacterSheet\Rules\StaticRuleBook;
use Tilttek\CharacterSheet\SheetRules;
use Tilttek\CharacterSheet\Tests\Unit\Fixture\Systems;

#[CoversClass(SheetRules::class)]
#[CoversClass(StaticRuleBook::class)]
#[CoversClass(InvalidSheet::class)]
final class SheetRulesTest extends TestCase
{
    public function testItOrdersEachFormulaAfterThoseItReads(): void
    {
        $rules = new SheetRules(Systems::lanterns(), [
            'defence' => '10 + dex_mod + gear.armour',
            'best' => 'max(defence, carry)',
            'dex_mod' => '(dex - 10) / 2',
            'carry' => 'str * 15 + gear.carry',
        ]);

        self::assertSame(['dex_mod', 'carry', 'defence', 'best'], array_keys($rules->derived));
        self::assertSame('10 + dex_mod + gear.armour', $rules->derived['defence']->text);
        self::assertSame(['armour', 'carry'], $rules->gear);
        self::assertSame('lanterns', $rules->systemKey());
        self::assertSame(20, $rules->maxLevel);
        self::assertSame([], $rules->pools);
    }

    public function testItOrdersFormulasThatNeedAnotherPass(): void
    {
        $rules = new SheetRules(Systems::lanterns(), ['a' => 'str', 'b' => 'c', 'c' => 'a', 'd' => 'b']);

        self::assertSame(['a', 'c', 'b', 'd'], array_keys($rules->derived));
    }

    public function testItKeepsTheOrderGivenWhenNothingWaits(): void
    {
        $rules = new SheetRules(Systems::lanterns(), ['b' => 'str', 'a' => 'dex', 'c' => 'level']);

        self::assertSame(['b', 'a', 'c'], array_keys($rules->derived));
        self::assertSame([], $rules->gear);
    }

    public function testItTakesParsedFormulasAndPools(): void
    {
        $formula = Formula::parse('level * 2');
        $rules = new SheetRules(Systems::lanterns(), ['ki' => $formula, 'other' => 'ki'], ['ki'], 1);

        self::assertSame($formula, $rules->derived['ki']);
        self::assertTrue($rules->isPool('ki'));
        self::assertFalse($rules->isPool('other'));
        self::assertSame(['ki'], $rules->pools);
        self::assertSame(1, $rules->maxLevel);
    }

    public function testItAcceptsItsLargestBounds(): void
    {
        $derived = [];
        foreach (range(1, SheetRules::MAX_DERIVED) as $index) {
            $derived['v'.$index] = 'level';
        }

        $rules = new SheetRules(Systems::lanterns(), $derived, array_map(static fn (int $index): string => 'v'.$index, range(1, SheetRules::MAX_POOLS)), SheetRules::MAX_LEVEL);

        self::assertCount(200, $rules->derived);
        self::assertCount(32, $rules->pools);
        self::assertSame(1_000, $rules->maxLevel);
    }

    /**
     * @return iterable<string, array{0: array<string, string>, 1: list<string>, 2: int, 3: string}>
     */
    public static function refusals(): iterable
    {
        yield 'a level of 0' => [[], [], 0, 'The highest level of the rules is 1 to 1000.'];
        yield 'a level too high' => [[], [], 1_001, 'The highest level of the rules is 1 to 1000.'];
        yield 'a key that is not one' => [['Defence' => '1'], [], 20, 'The key of a derived value "Defence" is 1 to 64 lowercase letters, digits or "_", not starting with a digit.'];
        yield 'a key with a dot' => [['gear.x' => '1'], [], 20, 'The key of a derived value "gear.x"'];
        yield 'the level' => [['level' => '1'], [], 20, 'The derived value "level" takes a name the formulas already read.'];
        yield 'the gear' => [['gear' => '1'], [], 20, 'The derived value "gear" takes a name the formulas already read.'];
        yield 'a function' => [['max' => '1'], [], 20, 'The derived value "max" takes a name the formulas already read.'];
        yield 'another function' => [['abs' => '1'], [], 20, 'The derived value "abs" takes a name the formulas already read.'];
        yield 'an attribute' => [['str' => '1'], [], 20, 'The derived value "str" takes a name the formulas already read.'];
        yield 'a pool that is not derived' => [['ki' => 'level'], ['qi'], 20, 'The pool "qi" is a derived value of the rules, listed once.'];
        yield 'a pool twice' => [['ki' => 'level'], ['ki', 'ki'], 20, 'The pool "ki" is a derived value of the rules, listed once.'];
    }

    /**
     * @param array<string, string> $derived
     * @param list<string>          $pools
     */
    #[DataProvider('refusals')]
    public function testItRefusesRulesOutOfTheirShape(array $derived, array $pools, int $maxLevel, string $message): void
    {
        $this->expectException(InvalidSheet::class);
        $this->expectExceptionMessageIsOrContains($message);

        new SheetRules(Systems::lanterns(), $derived, $pools, $maxLevel);
    }

    public function testItRefusesTooManyDerivedValues(): void
    {
        $derived = [];
        foreach (range(1, SheetRules::MAX_DERIVED + 1) as $index) {
            $derived['v'.$index] = 'level';
        }

        $this->expectException(InvalidSheet::class);
        $this->expectExceptionMessageIsOrContains('The rules hold 200 derived values at most.');

        new SheetRules(Systems::lanterns(), $derived);
    }

    public function testItRefusesTooManyPools(): void
    {
        $derived = [];
        foreach (range(1, SheetRules::MAX_POOLS + 1) as $index) {
            $derived['v'.$index] = 'level';
        }

        $this->expectException(InvalidSheet::class);
        $this->expectExceptionMessageIsOrContains('The rules hold 32 pools at most.');

        new SheetRules(Systems::lanterns(), $derived, array_keys($derived));
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function reservedAttributes(): iterable
    {
        yield 'level' => ['level'];
        yield 'gear' => ['gear.x'];
    }

    #[DataProvider('reservedAttributes')]
    public function testItRefusesASystemWhoseAttributeTakesAReadName(string $key): void
    {
        $this->expectException(InvalidSheet::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('The system lanterns has an attribute "%s", a name the formulas read otherwise.', $key));

        new SheetRules(Systems::lanterns([$key]));
    }

    public function testItTakesASystemWhoseAttributeIsCalledGear(): void
    {
        self::assertSame(['gear_mod' => 'gear'], array_map(strval(...), new SheetRules(Systems::lanterns(['gear']), ['gear_mod' => 'gear'])->derived));
    }

    public function testItRefusesAFormulaThatReadsAnUnknownName(): void
    {
        $this->expectException(InvalidFormula::class);
        $this->expectExceptionMessageIsOrContains('The formula of "defence" reads "wis", which is neither the level, an attribute of the system, a derived value nor the gear.');

        new SheetRules(Systems::lanterns(), ['defence' => 'level + str + wis']);
    }

    public function testItRefusesAFormulaThatCannotBeRead(): void
    {
        $this->expectException(InvalidFormula::class);

        new SheetRules(Systems::lanterns(), ['defence' => '10 +']);
    }

    public function testItRefusesFormulasThatReadOneAnotherInALoop(): void
    {
        $this->expectException(InvalidFormula::class);
        $this->expectExceptionMessageIsOrContains('The formulas of "a", "b", "c" read one another in a loop.');

        new SheetRules(Systems::lanterns(), ['d' => 'str', 'a' => 'c + d', 'b' => 'a', 'c' => 'b']);
    }

    public function testItRefusesAFormulaThatReadsItself(): void
    {
        $this->expectException(InvalidFormula::class);
        $this->expectExceptionMessageIsOrContains('The formulas of "a" read one another in a loop.');

        new SheetRules(Systems::lanterns(), ['a' => 'a + 1']);
    }

    public function testTheRuleBookGivesTheRulesOfASystem(): void
    {
        $rules = Systems::rules();
        $book = new StaticRuleBook($rules);

        self::assertSame($rules, $book->rules('lanterns'));
        self::assertNull($book->rules('other'));
        self::assertNull(new StaticRuleBook()->rules('lanterns'));
    }

    public function testTheRuleBookRefusesTwoRulesOfOneSystem(): void
    {
        $this->expectException(InvalidSheet::class);
        $this->expectExceptionMessageIsOrContains('The rules of the system lanterns are given twice.');

        new StaticRuleBook(Systems::rules(), Systems::rules());
    }
}
