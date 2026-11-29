<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\CharacterSheet\CharacterSheet;
use Tilttek\CharacterSheet\Exception\InvalidFormula;
use Tilttek\CharacterSheet\Exception\InvalidSheet;
use Tilttek\CharacterSheet\Exception\SheetRefused;
use Tilttek\CharacterSheet\Item;
use Tilttek\CharacterSheet\SheetCalculator;
use Tilttek\CharacterSheet\SheetRules;
use Tilttek\CharacterSheet\Tests\Unit\Fixture\Systems;
use Tilttek\CharacterSheet\View\ComputedSheet;
use Tilttek\CharacterSheet\View\Pool;

#[CoversClass(SheetCalculator::class)]
#[CoversClass(ComputedSheet::class)]
#[CoversClass(Pool::class)]
#[CoversClass(SheetRefused::class)]
final class SheetCalculatorTest extends TestCase
{
    public function testItComputesASheetByTheRulesOfItsSystem(): void
    {
        $sheet = new CharacterSheet('sheet-1', 'member-1', 'lanterns', 'Wren', Systems::attributes(), 3, [
            new Item('mail', 'Chain mail', 1, true, ['armour' => 5, 'stealth' => -1]),
            new Item('shield', 'Shield', 1, true, ['armour' => 2]),
            new Item('plate', 'Plate', 1, false, ['armour' => 8]),
            new Item('arrows', 'Arrows', 20, true, ['ammunition' => 1]),
        ], ['ki' => 1, 'hit_points' => 30]);

        $computed = new SheetCalculator()->compute($sheet, Systems::rules());

        self::assertSame('sheet-1', $computed->sheet);
        self::assertSame(3, $computed->level);
        self::assertSame(Systems::attributes(), $computed->attributes);
        self::assertSame(['armour' => 7, 'stealth' => -1, 'ammunition' => 1], $computed->gear);
        self::assertSame(['str_mod' => 2, 'dex_mod' => 1, 'defence' => 18, 'carry' => 210, 'ki' => 3, 'hit_points' => 24], $computed->derived);
        self::assertSame(['maximum' => 3, 'spent' => 1, 'remaining' => 2], $computed->pools['ki']->toArray());
        self::assertSame(['maximum' => 24, 'spent' => 30, 'remaining' => 0], $computed->pools['hit_points']->toArray());
        self::assertSame(18, $computed->value('defence'));
        self::assertSame(3, $computed->value('level'));
        self::assertSame(14, $computed->value('str'));
        self::assertSame(7, $computed->value('gear.armour'));
        self::assertSame([
            'level' => 3,
            'str' => 14, 'dex' => 12, 'con' => 10, 'luck' => 0,
            'str_mod' => 2, 'dex_mod' => 1, 'defence' => 18, 'carry' => 210, 'ki' => 3, 'hit_points' => 24,
            'gear.armour' => 7, 'gear.stealth' => -1, 'gear.ammunition' => 1,
        ], $computed->values());
        self::assertSame([
            'sheet' => 'sheet-1',
            'level' => 3,
            'attributes' => Systems::attributes(),
            'gear' => ['armour' => 7, 'stealth' => -1, 'ammunition' => 1],
            'derived' => ['str_mod' => 2, 'dex_mod' => 1, 'defence' => 18, 'carry' => 210, 'ki' => 3, 'hit_points' => 24],
            'pools' => [
                'ki' => ['maximum' => 3, 'spent' => 1, 'remaining' => 2],
                'hit_points' => ['maximum' => 24, 'spent' => 30, 'remaining' => 0],
            ],
        ], $computed->toArray());
    }

    public function testItCountsTheGearTheFormulasReadAsZeroWithoutEquipment(): void
    {
        $sheet = new CharacterSheet('sheet-1', 'member-1', 'lanterns', 'Wren', Systems::attributes());

        $computed = new SheetCalculator()->compute($sheet, Systems::rules());

        self::assertSame(['armour' => 0], $computed->gear);
        self::assertSame(11, $computed->derived['defence']);
        self::assertSame(['maximum' => 1, 'spent' => 0, 'remaining' => 1], $computed->pools['ki']->toArray());
    }

    public function testItAddsTheAdjustmentsBeforeDerivingAnything(): void
    {
        $sheet = new CharacterSheet('sheet-1', 'member-1', 'lanterns', 'Wren', Systems::attributes());

        $computed = new SheetCalculator()->compute($sheet, Systems::rules(), ['str' => -4, 'dex' => CharacterSheet::MAX_ATTRIBUTE]);

        self::assertSame(10, $computed->attributes['str']);
        self::assertSame(1_000_012, $computed->attributes['dex']);
        self::assertSame(0, $computed->derived['str_mod']);
        self::assertSame(150, $computed->derived['carry']);
        self::assertSame(-1_000_000, new SheetCalculator()->compute($sheet, Systems::rules(), ['luck' => -CharacterSheet::MAX_ATTRIBUTE])->attributes['luck']);
    }

    public function testItRefusesTheRulesOfAnotherSystem(): void
    {
        $sheet = new CharacterSheet('sheet-1', 'member-1', 'other', 'Wren', Systems::attributes());

        $this->expectException(InvalidSheet::class);
        $this->expectExceptionMessageIsOrContains('The sheet sheet-1 is of the system other, not lanterns.');

        new SheetCalculator()->compute($sheet, Systems::rules());
    }

    public function testItRefusesAnAdjustmentOfAnAttributeTheSheetDoesNotHold(): void
    {
        $sheet = new CharacterSheet('sheet-1', 'member-1', 'lanterns', 'Wren', Systems::attributes());

        $this->expectException(InvalidSheet::class);
        $this->expectExceptionMessageIsOrContains('The sheet sheet-1 has no attribute "wis" to adjust.');

        new SheetCalculator()->compute($sheet, Systems::rules(), ['wis' => 1]);
    }

    public function testItRefusesAnAdjustmentOutOfItsBounds(): void
    {
        $sheet = new CharacterSheet('sheet-1', 'member-1', 'lanterns', 'Wren', Systems::attributes());

        $this->expectException(InvalidSheet::class);
        $this->expectExceptionMessageIsOrContains('An adjustment is -1000000 to 1000000.');

        new SheetCalculator()->compute($sheet, Systems::rules(), ['str' => -1_000_001]);
    }

    public function testItLetsAFormulaThatCannotBeComputedFail(): void
    {
        $rules = new SheetRules(Systems::lanterns(), ['ratio' => 'str / (luck - luck)']);
        $sheet = new CharacterSheet('sheet-1', 'member-1', 'lanterns', 'Wren', Systems::attributes());

        $this->expectException(InvalidFormula::class);
        $this->expectExceptionMessageIsOrContains('divides by zero');

        new SheetCalculator()->compute($sheet, $rules);
    }

    public function testTheComputedSheetRefusesAValueItDoesNotHold(): void
    {
        $sheet = new CharacterSheet('sheet-1', 'member-1', 'lanterns', 'Wren', Systems::attributes());

        $this->expectException(SheetRefused::class);
        $this->expectExceptionMessageIsOrContains('The sheet sheet-1 has no value "wis".');

        new SheetCalculator()->compute($sheet, Systems::rules())->value('wis');
    }

    public function testAPoolNeverHasFewerThanZeroLeft(): void
    {
        self::assertSame(0, new Pool(3, 5)->remaining());
        self::assertSame(0, new Pool(3, 3)->remaining());
        self::assertSame(1, new Pool(3, 2)->remaining());
        self::assertSame(0, new Pool(-2, 0)->remaining());
    }
}
