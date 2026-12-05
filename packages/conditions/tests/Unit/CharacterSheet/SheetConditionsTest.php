<?php

declare(strict_types=1);

namespace Tilttek\Conditions\Tests\Unit\CharacterSheet;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\CharacterSheet\CharacterSheet;
use Tilttek\CharacterSheet\Exception\InvalidSheet;
use Tilttek\CharacterSheet\Item;
use Tilttek\CharacterSheet\SheetRules;
use Tilttek\Conditions\CharacterSheet\SheetConditions;
use Tilttek\Conditions\ConditionCatalogue;
use Tilttek\Conditions\ConditionDefinition;
use Tilttek\Conditions\Conditions;
use Tilttek\Conditions\Effect\AppliedModifier;
use Tilttek\Conditions\Effect\StatValue;
use Tilttek\Conditions\Exception\InvalidCondition;
use Tilttek\Conditions\Modifier;
use Tilttek\Conditions\Stacking;
use Tilttek\Conditions\Store\InMemoryConditionStore;
use Tilttek\RpgSystems\Attribute;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Translations;

#[CoversClass(SheetConditions::class)]
final class SheetConditionsTest extends TestCase
{
    private Conditions $conditions;

    private SheetConditions $sheetConditions;

    protected function setUp(): void
    {
        $this->conditions = new Conditions(
            new InMemoryConditionStore(),
            new ConditionCatalogue([
                new ConditionDefinition('weakened', Stacking::Highest, 4, [Modifier::add('str', -2, true)]),
                new ConditionDefinition('hasted', modifiers: [Modifier::add('dex', 2)]),
                new ConditionDefinition('shielded', modifiers: [Modifier::add('defence', 2)]),
                new ConditionDefinition('exposed', modifiers: [Modifier::add('gear.armour', -3)]),
                new ConditionDefinition('drained', modifiers: [Modifier::override('luck', -1_000_000)]),
            ]),
            new MockClock(new DateTimeImmutable('2027-01-01 12:00:00', new DateTimeZone('UTC'))),
        );
        $this->sheetConditions = new SheetConditions($this->conditions);
    }

    public function testWithoutConditionsTheSheetIsComputedAsItIs(): void
    {
        $computed = $this->sheetConditions->compute('sheet-1', $this->sheet(), $this->rules());

        self::assertSame(['str' => 14, 'dex' => 12, 'luck' => 0], $computed->attributes);
        self::assertSame(['str_mod' => 2, 'dex_mod' => 1, 'defence' => 16, 'carry' => 210, 'ki' => 3], $computed->derived);
    }

    public function testConditionsOnAttributesCountBeforeAnythingIsDerived(): void
    {
        $this->conditions->apply('sheet-1', 'weakened', 2);
        $this->conditions->apply('sheet-1', 'hasted');

        $computed = $this->sheetConditions->compute('sheet-1', $this->sheet(), $this->rules());

        self::assertSame('sheet-1', $computed->sheet);
        self::assertSame(['str' => 10, 'dex' => 14, 'luck' => 0], $computed->attributes);
        self::assertSame(['str_mod' => 0, 'dex_mod' => 2, 'defence' => 17, 'carry' => 150, 'ki' => 3], $computed->derived);
        self::assertSame(['maximum' => 3, 'spent' => 1, 'remaining' => 2], $computed->pools['ki']->toArray());
    }

    public function testTheConditionsAreThoseOfTheCharacterGiven(): void
    {
        $this->conditions->apply('ada', 'weakened', 2);

        $computed = $this->sheetConditions->compute('ada', $this->sheet(), $this->rules());

        self::assertSame(10, $computed->attributes['str']);
        self::assertSame(14, $this->sheetConditions->compute('sheet-1', $this->sheet(), $this->rules())->attributes['str']);
    }

    public function testEveryValueOnceTheConditionsAreCounted(): void
    {
        $this->conditions->apply('sheet-1', 'weakened', 1);
        $this->conditions->apply('sheet-1', 'shielded');
        $this->conditions->apply('sheet-1', 'exposed');

        $values = $this->sheetConditions->effective('sheet-1', $this->sheet(), $this->rules());

        self::assertSame(
            ['level', 'str', 'dex', 'luck', 'str_mod', 'dex_mod', 'defence', 'carry', 'ki', 'gear.armour'],
            array_keys($values),
        );
        self::assertSame([
            'level' => [3, 3],
            'str' => [14, 12],
            'dex' => [12, 12],
            'luck' => [0, 0],
            'str_mod' => [1, 1],
            'dex_mod' => [1, 1],
            'defence' => [16, 18],
            'carry' => [180, 180],
            'ki' => [3, 3],
            'gear.armour' => [5, 2],
        ], array_map(static fn (StatValue $value): array => [$value->base, $value->value], $values));
        self::assertSame('weakened', $values['str']->contributions[0]->condition);
        self::assertSame(['shielded'], array_map(static fn (AppliedModifier $one): string => $one->condition, $values['defence']->contributions));
        self::assertSame([], $values['str_mod']->contributions);
    }

    public function testAConditionBeyondWhatAnAdjustmentAllowsIsRefusedByTheSheet(): void
    {
        $this->conditions->apply('sheet-1', 'drained');
        $sheet = $this->sheet()->with(attributes: ['str' => 14, 'dex' => 12, 'luck' => 1]);

        $this->expectException(InvalidSheet::class);
        $this->expectExceptionMessageIsOrContains('An adjustment is -1000000 to 1000000.');
        $this->sheetConditions->compute('sheet-1', $sheet, $this->rules());
    }

    public function testAValueBeyondTheBoundsOfTheConditionsIsRefused(): void
    {
        $sheet = $this->sheet()->with(attributes: ['str' => 14, 'dex' => 12, 'luck' => 1_000_000]);
        $rules = new SheetRules($this->system(), ['big' => 'luck * 2000'], maxLevel: 10);

        $this->expectException(InvalidCondition::class);
        $this->sheetConditions->effective('sheet-1', $sheet, $rules);
    }

    public function testTheIdentifierOfTheCharacterIsChecked(): void
    {
        $this->expectException(InvalidCondition::class);
        $this->sheetConditions->compute('not one', $this->sheet(), $this->rules());
    }

    private function sheet(): CharacterSheet
    {
        return new CharacterSheet('sheet-1', 'member-1', 'lanterns', 'Wren', ['str' => 14, 'dex' => 12, 'luck' => 0], 3, [
            new Item('mail', 'Chain mail', equipped: true, bonuses: ['armour' => 5]),
        ], ['ki' => 1]);
    }

    private function rules(): SheetRules
    {
        return new SheetRules($this->system(), [
            'str_mod' => '(str - 10) / 2',
            'dex_mod' => '(dex - 10) / 2',
            'defence' => '10 + dex_mod + gear.armour',
            'carry' => 'str * 15',
            'ki' => 'level',
        ], ['ki'], 10);
    }

    private function system(): GameSystem
    {
        $source = new Provenance('Lanterns', Licence::Owned);

        return new GameSystem('lanterns', new Translations(['en' => 'Lanterns']), $source, attributes: [
            new Attribute('str', new Translations(['en' => 'Strength']), $source, minimum: 1, maximum: 20),
            new Attribute('dex', new Translations(['en' => 'Dexterity']), $source, minimum: 1, maximum: 20),
            new Attribute('luck', new Translations(['en' => 'Luck']), $source),
        ]);
    }
}
