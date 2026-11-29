<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\CharacterRetirement\Exception\InvalidEnding;
use Tilttek\CharacterRetirement\FrozenSheet;
use Tilttek\CharacterRetirement\Internal\Identifier;
use Tilttek\CharacterRetirement\Internal\Text;
use Tilttek\CharacterRetirement\Tests\Unit\Fixture\Endings;
use Tilttek\CharacterRetirement\Tests\Unit\Fixture\Systems;
use Tilttek\CharacterSheet\CharacterSheet;
use Tilttek\CharacterSheet\Item;
use Tilttek\CharacterSheet\SheetCalculator;
use Tilttek\CharacterSheet\View\ComputedSheet;

#[CoversClass(FrozenSheet::class)]
#[CoversClass(InvalidEnding::class)]
#[CoversClass(Identifier::class)]
#[CoversClass(Text::class)]
final class FrozenSheetTest extends TestCase
{
    public function testItFreezesASheetAsItsRulesComputeIt(): void
    {
        $sheet = new CharacterSheet(
            'sheet-1',
            'member-1',
            'lanterns',
            'Wren',
            Systems::attributes(),
            3,
            [new Item('mail', 'Chain mail', equipped: true, bonuses: ['armour' => 5]), new Item('arrows', 'Arrows', 20)],
            ['ki' => 2],
            ['campaign-7' => ['faction' => 'Lamplighters', 'downtime' => 3], 'campaign-8' => ['faction' => 'Other']],
        );
        $computed = new SheetCalculator()->compute($sheet, Systems::rules());

        $frozen = FrozenSheet::of($sheet, $computed, 'campaign-7');

        self::assertSame([
            'name' => 'Wren',
            'system' => 'lanterns',
            'level' => 3,
            'attributes' => Systems::attributes(),
            'derived' => ['str_mod' => 2, 'defence' => 15, 'ki' => 3, 'hit_points' => 24],
            'pools' => ['ki' => 1, 'hit_points' => 24],
            'items' => ['mail' => ['name' => 'Chain mail', 'quantity' => 1], 'arrows' => ['name' => 'Arrows', 'quantity' => 20]],
            'fields' => ['faction' => 'Lamplighters', 'downtime' => 3],
        ], $frozen->toArray());
        self::assertSame([], FrozenSheet::of($sheet, $computed, 'campaign-9')->fields);
    }

    public function testItRefusesTheComputedSheetOfAnotherSheet(): void
    {
        $sheet = new CharacterSheet('sheet-1', 'member-1', 'lanterns', 'Wren', Systems::attributes());

        $this->expectException(InvalidEnding::class);
        $this->expectExceptionMessageIsOrContains('The computed sheet sheet-2 is not the sheet sheet-1.');

        FrozenSheet::of($sheet, new ComputedSheet('sheet-2', 1, [], [], [], []), 'campaign-7');
    }

    public function testItReadsBackWhatItWrites(): void
    {
        $frozen = Endings::frozen();
        $read = FrozenSheet::fromArray($frozen->toArray());

        self::assertTrue($read->sameAs($frozen));
        self::assertSame($frozen->toArray(), $read->toArray());
        self::assertFalse($read->sameAs(new FrozenSheet('Wren', 'lanterns', 4)));
        self::assertSame(['name', 'system', 'level', 'attributes', 'derived', 'pools', 'items', 'fields'], array_keys($frozen->toArray()));
    }

    public function testItHoldsEveryBoundAtItsLastAllowedValue(): void
    {
        $frozen = new FrozenSheet(
            str_repeat('é', 120),
            'lanterns',
            1_000,
            self::numbers(64, 1_000_000),
            self::numbers(200, -1_000_000_000_000),
            self::numbers(32, 1_000_000_000_000),
            self::items(500, 10_000),
            [...self::fields(63, -1_000_000_000), 'note' => str_repeat("a\n", 1_000)],
        );

        self::assertSame(1_000, $frozen->level);
        self::assertCount(500, $frozen->items);
        self::assertSame(1, new FrozenSheet('W', 'l', 1, ['a' => -1_000_000], ['a' => 1_000_000_000_000], ['a' => 0], ['a' => ['name' => 'A', 'quantity' => 1]], ['a' => 1_000_000_000, 'b' => '', 'c' => true])->level);
        self::assertTrue(FrozenSheet::fromArray($frozen->toArray())->sameAs($frozen));
    }

    /**
     * @param array<string, mixed> $values
     */
    #[DataProvider('outOfBounds')]
    public function testItRefusesAValueBeyondItsBounds(array $values, string $message): void
    {
        $this->expectException(InvalidEnding::class);
        $this->expectExceptionMessageIsOrContains($message);

        FrozenSheet::fromArray([...Endings::frozen()->toArray(), ...$values]);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function outOfBounds(): iterable
    {
        yield 'an empty name' => [['name' => ''], 'The name of a character is 1 to 120 characters, without control characters or surrounding spaces.'];
        yield 'a long name' => [['name' => str_repeat('é', 121)], 'The name of a character is 1 to 120'];
        yield 'a name with a space around' => [['name' => 'Wren '], 'The name of a character is 1 to 120'];
        yield 'a name with a line break' => [['name' => "Wren\nAsh"], 'The name of a character is 1 to 120'];
        yield 'an empty system' => [['system' => ''], 'The key of a system is 1 to 120'];
        yield 'level 0' => [['level' => 0], 'The level of a sheet is 1 to 1000.'];
        yield 'level 1 001' => [['level' => 1_001], 'The level of a sheet is 1 to 1000.'];
        yield 'too many attributes' => [['attributes' => self::numbers(65, 1)], 'A frozen sheet holds 64 keys of an attribute at most.'];
        yield 'an attribute too high' => [['attributes' => ['str' => 1_000_001]], 'The value of an attribute is -1000000 to 1000000.'];
        yield 'an attribute too low' => [['attributes' => ['str' => -1_000_001]], 'The value of an attribute is -1000000 to 1000000.'];
        yield 'an attribute key' => [['attributes' => ['Str' => 1]], 'The key of an attribute is 1 to 64 lowercase letters, digits or "_", not starting with a digit.'];
        yield 'too many derived values' => [['derived' => self::numbers(201, 1)], 'A frozen sheet holds 200 keys of a derived value at most.'];
        yield 'a derived value too high' => [['derived' => ['a' => 1_000_000_000_001]], 'The value of a derived value is -1000000000000 to 1000000000000.'];
        yield 'a derived value too low' => [['derived' => ['a' => -1_000_000_000_001]], 'The value of a derived value is -1000000000000 to 1000000000000.'];
        yield 'too many pools' => [['pools' => self::numbers(33, 1)], 'A frozen sheet holds 32 keys of a pool at most.'];
        yield 'a pool below 0' => [['pools' => ['ki' => -1]], 'The value of a pool is 0 to 1000000000000.'];
        yield 'a pool too high' => [['pools' => ['ki' => 1_000_000_000_001]], 'The value of a pool is 0 to 1000000000000.'];
        yield 'too many items' => [['items' => self::items(501, 1)], 'A sheet holds 500 items at most.'];
        yield 'an item identifier' => [['items' => ['1a' => ['name' => 'A', 'quantity' => 1]]], 'The identifier of an item is 1 to 128'];
        yield 'an item name' => [['items' => ['a' => ['name' => '', 'quantity' => 1]]], 'The name of an item is 1 to 120'];
        yield 'no item' => [['items' => ['a' => ['name' => 'A', 'quantity' => 0]]], 'The quantity of an item is 1 to 10000.'];
        yield 'too many of an item' => [['items' => ['a' => ['name' => 'A', 'quantity' => 10_001]]], 'The quantity of an item is 1 to 10000.'];
        yield 'too many fields' => [['fields' => self::fields(65, 1)], 'A campaign keeps 64 fields at most on a sheet.'];
        yield 'a field key' => [['fields' => ['Faction' => 'x']], 'The key of a field is 1 to 64'];
        yield 'a field number too high' => [['fields' => ['a' => 1_000_000_001]], 'A number of a field is -1000000000 to 1000000000.'];
        yield 'a field number too low' => [['fields' => ['a' => -1_000_000_001]], 'A number of a field is -1000000000 to 1000000000.'];
        yield 'a field text too long' => [['fields' => ['a' => str_repeat('a', 2_001)]], 'The text of a field is up to 2000 characters, without control characters other than line breaks.'];
        yield 'a field text with a tab' => [['fields' => ['a' => "a\tb"]], 'The text of a field is up to 2000'];
    }

    /**
     * @param array<mixed> $values
     */
    #[DataProvider('malformed')]
    public function testItRefusesADocumentOutOfItsShape(array $values, string $message): void
    {
        $this->expectException(InvalidEnding::class);
        $this->expectExceptionMessageIsOrContains($message);

        FrozenSheet::fromArray($values);
    }

    /**
     * @return iterable<string, array{array<mixed>, string}>
     */
    public static function malformed(): iterable
    {
        $valid = Endings::frozen()->toArray();
        $keys = 'A frozen sheet holds exactly the keys name, system, level, attributes, derived, pools, items, fields.';
        $without = $valid;
        unset($without['fields']);

        yield 'nothing' => [[], $keys];
        yield 'a key missing' => [$without, $keys];
        yield 'a key unknown in place of one' => [[...$without, 'other' => []], $keys];
        yield 'a key more' => [[...$valid, 'other' => []], $keys];
        yield 'a list' => [array_values($valid), $keys];
        yield 'a name not a text' => [[...$valid, 'name' => 1], 'The name and the system of a frozen sheet are texts, its level a whole number.'];
        yield 'a system not a text' => [[...$valid, 'system' => null], 'The name and the system of a frozen sheet are texts'];
        yield 'a level not a number' => [[...$valid, 'level' => '3'], 'The name and the system of a frozen sheet are texts'];
        yield 'attributes not a map' => [[...$valid, 'attributes' => 'str'], 'The attributes of a frozen sheet are a map of whole numbers.'];
        yield 'an attribute not a number' => [[...$valid, 'attributes' => ['str' => '14']], 'The attributes of a frozen sheet are a map of whole numbers.'];
        yield 'an attribute without a key' => [[...$valid, 'attributes' => [14]], 'The attributes of a frozen sheet are a map of whole numbers.'];
        yield 'derived values not numbers' => [[...$valid, 'derived' => ['a' => 1.5]], 'The derived of a frozen sheet are a map of whole numbers.'];
        yield 'pools not a map' => [[...$valid, 'pools' => null], 'The pools of a frozen sheet are a map of whole numbers.'];
        yield 'items not a map' => [[...$valid, 'items' => 'mail'], 'The items of a frozen sheet are a map of names and quantities.'];
        yield 'an item without a key' => [[...$valid, 'items' => [['name' => 'A', 'quantity' => 1]]], 'The items of a frozen sheet are a map of names and quantities.'];
        yield 'an item not a map' => [[...$valid, 'items' => ['a' => 'A']], 'The items of a frozen sheet are a map of names and quantities.'];
        yield 'an item without a quantity' => [[...$valid, 'items' => ['a' => ['name' => 'A', 'count' => 1]]], 'The items of a frozen sheet are a map of names and quantities.'];
        yield 'an item with a key more' => [[...$valid, 'items' => ['a' => ['name' => 'A', 'quantity' => 1, 'more' => 1]]], 'The items of a frozen sheet are a map of names and quantities.'];
        yield 'an item with one key' => [[...$valid, 'items' => ['a' => ['name' => 'A']]], 'The items of a frozen sheet are a map of names and quantities.'];
        yield 'an item name not a text' => [[...$valid, 'items' => ['a' => ['name' => 1, 'quantity' => 1]]], 'The items of a frozen sheet are a map of names and quantities.'];
        yield 'an item quantity not a number' => [[...$valid, 'items' => ['a' => ['name' => 'A', 'quantity' => '1']]], 'The items of a frozen sheet are a map of names and quantities.'];
        yield 'fields not a map' => [[...$valid, 'fields' => 1], 'The fields of a frozen sheet are a map of texts, whole numbers and booleans.'];
        yield 'a field without a key' => [[...$valid, 'fields' => ['x']], 'The fields of a frozen sheet are a map of texts, whole numbers and booleans.'];
        yield 'a field of another type' => [[...$valid, 'fields' => ['a' => null]], 'The fields of a frozen sheet are a map of texts, whole numbers and booleans.'];
        yield 'a field of a list' => [[...$valid, 'fields' => ['a' => []]], 'The fields of a frozen sheet are a map of texts, whole numbers and booleans.'];
    }

    public function testItReadsEveryTypeOfField(): void
    {
        $frozen = FrozenSheet::fromArray([...Endings::frozen()->toArray(), 'fields' => ['a' => 'x', 'b' => 2, 'c' => false]]);

        self::assertSame(['a' => 'x', 'b' => 2, 'c' => false], $frozen->fields);
    }

    /**
     * @return array<string, int>
     */
    private static function numbers(int $count, int $value): array
    {
        $numbers = [];
        foreach (range(1, $count) as $index) {
            $numbers['k'.$index] = $value;
        }

        return $numbers;
    }

    /**
     * @return array<string, array{name: string, quantity: int}>
     */
    private static function items(int $count, int $quantity): array
    {
        $items = [];
        foreach (range(1, $count) as $index) {
            $items['item-'.$index] = ['name' => 'Item '.$index, 'quantity' => $quantity];
        }

        return $items;
    }

    /**
     * @return array<string, int>
     */
    private static function fields(int $count, int $value): array
    {
        $fields = [];
        foreach (range(1, $count) as $index) {
            $fields['f'.$index] = $value;
        }

        return $fields;
    }
}
