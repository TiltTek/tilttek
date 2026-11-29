<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\CharacterSheet\CharacterSheet;
use Tilttek\CharacterSheet\Exception\InvalidSheet;
use Tilttek\CharacterSheet\Exception\SheetConflict;
use Tilttek\CharacterSheet\Internal\Text;
use Tilttek\CharacterSheet\Item;
use Tilttek\CharacterSheet\Store\InMemorySheetStore;

#[CoversClass(CharacterSheet::class)]
#[CoversClass(InMemorySheetStore::class)]
#[CoversClass(SheetConflict::class)]
#[CoversClass(Text::class)]
final class CharacterSheetTest extends TestCase
{
    public function testItHoldsACharacter(): void
    {
        $rope = new Item('rope', 'Rope');
        $sword = new Item('sword', 'Sword', equipped: true);
        $sheet = new CharacterSheet('sheet-1', 'member-1', 'lanterns', 'Wren', ['str' => 14], 3, [$rope, $sword], ['ki' => 2], ['campaign-1' => ['faction' => 'Lamplighters', 'downtime' => 4, 'trusted' => true]], 5);

        self::assertSame('sheet-1', $sheet->id);
        self::assertSame('member-1', $sheet->owner);
        self::assertSame('lanterns', $sheet->system);
        self::assertSame('Wren', $sheet->name);
        self::assertSame(['str' => 14], $sheet->attributes);
        self::assertSame(3, $sheet->level);
        self::assertSame(['rope' => $rope, 'sword' => $sword], $sheet->items);
        self::assertSame($sword, $sheet->item('sword'));
        self::assertNull($sheet->item('shield'));
        self::assertSame(['ki' => 2], $sheet->spent);
        self::assertTrue($sheet->joined('campaign-1'));
        self::assertFalse($sheet->joined('campaign-2'));
        self::assertSame(['faction' => 'Lamplighters', 'downtime' => 4, 'trusted' => true], $sheet->fields('campaign-1'));
        self::assertSame([], $sheet->fields('campaign-2'));
        self::assertSame(5, $sheet->version);
    }

    public function testItHasDefaults(): void
    {
        $sheet = new CharacterSheet('sheet-1', 'member-1', 'lanterns', 'Wren');

        self::assertSame([], $sheet->attributes);
        self::assertSame(1, $sheet->level);
        self::assertSame([], $sheet->items);
        self::assertSame([], $sheet->spent);
        self::assertSame([], $sheet->campaigns);
        self::assertSame(0, $sheet->version);
    }

    public function testItChangesSomeValuesAndKeepsTheOthers(): void
    {
        $sheet = new CharacterSheet('sheet-1', 'member-1', 'lanterns', 'Wren', ['str' => 14], 3, [new Item('rope', 'Rope')], ['ki' => 2], ['campaign-1' => []], 5);
        $same = $sheet->with();
        $changed = $sheet->with('Wren the Bold', ['str' => 15], 4, [], ['ki' => 1], [], 6);

        self::assertTrue($same->sameAs($sheet));
        self::assertSame(['str' => 14], $same->attributes);
        self::assertSame(3, $same->level);
        self::assertSame(['rope'], array_keys($same->items));
        self::assertSame(['ki' => 2], $same->spent);
        self::assertSame(['campaign-1' => []], $same->campaigns);
        self::assertSame(5, $same->version);
        self::assertSame('Wren the Bold', $changed->name);
        self::assertSame(['str' => 15], $changed->attributes);
        self::assertSame(4, $changed->level);
        self::assertSame([], $changed->items);
        self::assertSame(['ki' => 1], $changed->spent);
        self::assertSame([], $changed->campaigns);
        self::assertSame(6, $changed->version);
        self::assertSame('sheet-1', $changed->id);
        self::assertSame('member-1', $changed->owner);
        self::assertSame('lanterns', $changed->system);
    }

    public function testItComparesItsValuesStrictlyButNotItsVersion(): void
    {
        $sheet = new CharacterSheet('sheet-1', 'member-1', 'lanterns', 'Wren', ['str' => 14], 1, [new Item('rope', 'Rope')], [], ['campaign-1' => ['note' => '1']]);

        self::assertTrue($sheet->sameAs($sheet->with(version: 3)));
        self::assertTrue($sheet->sameAs($sheet->with(items: [new Item('rope', 'Rope')])));
        self::assertFalse($sheet->sameAs(new CharacterSheet('sheet-2', 'member-1', 'lanterns', 'Wren', ['str' => 14], 1, [new Item('rope', 'Rope')], [], ['campaign-1' => ['note' => '1']])));
        self::assertFalse($sheet->sameAs(new CharacterSheet('sheet-1', 'member-2', 'lanterns', 'Wren', ['str' => 14], 1, [new Item('rope', 'Rope')], [], ['campaign-1' => ['note' => '1']])));
        self::assertFalse($sheet->sameAs(new CharacterSheet('sheet-1', 'member-1', 'other', 'Wren', ['str' => 14], 1, [new Item('rope', 'Rope')], [], ['campaign-1' => ['note' => '1']])));
        self::assertFalse($sheet->sameAs($sheet->with(name: 'Wren II')));
        self::assertFalse($sheet->sameAs($sheet->with(attributes: ['str' => 15])));
        self::assertFalse($sheet->sameAs($sheet->with(level: 2)));
        self::assertFalse($sheet->sameAs($sheet->with(items: [new Item('rope', 'Rope', 2)])));
        self::assertFalse($sheet->sameAs($sheet->with(items: [new Item('rope', 'Rope', equipped: true)])));
        self::assertFalse($sheet->sameAs($sheet->with(items: [new Item('rope', 'Rope', bonuses: ['climb' => 1])])));
        self::assertFalse($sheet->sameAs($sheet->with(items: [new Item('rope', 'Hemp rope')])));
        self::assertFalse($sheet->sameAs($sheet->with(items: [new Item('cord', 'Rope')])));
        self::assertFalse($sheet->sameAs($sheet->with(spent: ['ki' => 1])));
        self::assertFalse($sheet->sameAs($sheet->with(campaigns: ['campaign-1' => ['note' => 1]])));
    }

    public function testItAcceptsItsLargestBounds(): void
    {
        $attributes = [];
        foreach (range(1, CharacterSheet::MAX_ATTRIBUTES) as $index) {
            $attributes['a'.$index] = 0 === $index % 2 ? CharacterSheet::MAX_ATTRIBUTE : -CharacterSheet::MAX_ATTRIBUTE;
        }

        $fields = [];
        foreach (range(1, CharacterSheet::MAX_FIELDS) as $index) {
            $fields['f'.$index] = 0 === $index % 2 ? CharacterSheet::MAX_FIELD_NUMBER : -CharacterSheet::MAX_FIELD_NUMBER;
        }

        $fields['f1'] = str_repeat("é\n", 1_000);
        $campaigns = [];
        foreach (range(1, CharacterSheet::MAX_CAMPAIGNS) as $index) {
            $campaigns['c'.$index] = $fields;
        }

        $items = array_map(static fn (int $index): Item => new Item('i'.$index, 'Item'), range(1, CharacterSheet::MAX_ITEMS));
        $sheet = new CharacterSheet('sheet-1', 'member-1', 'lanterns', 'Wren', $attributes, 1_000, $items, ['ki' => 1, 'hp' => 1_000_000_000_000], $campaigns);

        self::assertCount(64, $sheet->attributes);
        self::assertCount(500, $sheet->items);
        self::assertCount(32, $sheet->campaigns);
        self::assertSame(1_000, $sheet->level);
    }

    /**
     * @return iterable<string, array{0: array{id?: string, owner?: string, system?: string, name?: string, attributes?: array<string, int>, level?: int, items?: list<Item>, spent?: array<string, int>, campaigns?: array<string, array<string, string|int|bool>>, version?: int}, 1: string}>
     */
    public static function refusals(): iterable
    {
        yield 'a sheet identifier' => [['id' => 'sheet 1'], 'The identifier of a sheet is 1 to 128'];
        yield 'an owner identifier' => [['owner' => 'a@b'], 'The identifier of an owner is 1 to 128'];
        yield 'an empty system' => [['system' => ''], 'The key of a system is 1 to 120 characters'];
        yield 'an empty name' => [['name' => ''], 'The name of a character is 1 to 120 characters, without control characters or surrounding spaces.'];
        yield 'too many attributes' => [['attributes' => array_fill_keys(array_map(static fn (int $index): string => 'a'.$index, range(1, 65)), 1)], 'A sheet holds 64 attributes at most.'];
        yield 'an attribute too large' => [['attributes' => ['str' => 1_000_001]], 'An attribute is -1000000 to 1000000.'];
        yield 'an attribute too low' => [['attributes' => ['str' => -1_000_001]], 'An attribute is -1000000 to 1000000.'];
        yield 'a level of 0' => [['level' => 0], 'The level of a sheet is 1 to 1000.'];
        yield 'a level too high' => [['level' => 1_001], 'The level of a sheet is 1 to 1000.'];
        yield 'too many items' => [['items' => array_map(static fn (int $index): Item => new Item('i'.$index, 'Item'), range(1, 501))], 'A sheet holds 500 items at most.'];
        yield 'an item twice' => [['items' => [new Item('rope', 'Rope'), new Item('rope', 'Rope')]], 'The item rope comes twice on the sheet.'];
        yield 'a pool that is not a key' => [['spent' => ['Ki' => 1]], 'The key of a pool "Ki"'];
        yield 'no charge spent' => [['spent' => ['ki' => 0]], 'The charges spent from a pool are 1 to 1000000000000; a pool with none spent is left out.'];
        yield 'too many charges spent' => [['spent' => ['ki' => 1_000_000_000_001]], 'The charges spent from a pool are 1 to 1000000000000'];
        yield 'too many campaigns' => [['campaigns' => array_fill_keys(array_map(static fn (int $index): string => 'c'.$index, range(1, 33)), [])], 'A sheet joins 32 campaigns at most.'];
        yield 'a campaign identifier' => [['campaigns' => ['1st' => []]], 'The identifier of a campaign is 1 to 128'];
        yield 'too many fields' => [['campaigns' => ['c1' => array_fill_keys(array_map(static fn (int $index): string => 'f'.$index, range(1, 65)), true)]], 'A campaign keeps 64 fields at most on a sheet.'];
        yield 'a field that is not a key' => [['campaigns' => ['c1' => ['Faction' => 'x']]], 'The key of a field "Faction"'];
        yield 'a field text too long' => [['campaigns' => ['c1' => ['note' => str_repeat('a', 2_001)]]], 'The field "note" is up to 2000 characters, without control characters other than line breaks.'];
        yield 'a field text with a control character' => [['campaigns' => ['c1' => ['note' => "a\tb"]]], 'The field "note" is up to 2000 characters'];
        yield 'a field number too large' => [['campaigns' => ['c1' => ['count' => 1_000_000_001]]], 'A number of a field is -1000000000 to 1000000000.'];
        yield 'a field number too low' => [['campaigns' => ['c1' => ['count' => -1_000_000_001]]], 'A number of a field is -1000000000 to 1000000000.'];
        yield 'a version below 0' => [['version' => -1], 'The version of a sheet is 0 or more.'];
    }

    /**
     * @param array{id?: string, owner?: string, system?: string, name?: string, attributes?: array<string, int>, level?: int, items?: list<Item>, spent?: array<string, int>, campaigns?: array<string, array<string, string|int|bool>>, version?: int} $values
     */
    #[DataProvider('refusals')]
    public function testItRefusesASheetOutOfItsShape(array $values, string $message): void
    {
        $this->expectException(InvalidSheet::class);
        $this->expectExceptionMessageIsOrContains($message);

        new CharacterSheet(...[
            'id' => 'sheet-1',
            'owner' => 'member-1',
            'system' => 'lanterns',
            'name' => 'Wren',
            ...$values,
        ]);
    }

    public function testTheStoreKeepsEachSheetAtAVersion(): void
    {
        $store = new InMemorySheetStore();
        $sheet = new CharacterSheet('sheet-1', 'member-1', 'lanterns', 'Wren');

        $before = $store->sheet('sheet-1');
        $kept = $store->save($sheet);
        $read = $store->sheet('sheet-1');
        $renamed = $store->save($kept->with(name: 'Wren II'));
        $again = $store->sheet('sheet-1');
        $store->delete($renamed);
        $after = $store->sheet('sheet-1');

        self::assertNull($before);
        self::assertSame(1, $kept->version);
        self::assertSame($kept, $read);
        self::assertSame(2, $renamed->version);
        self::assertSame($renamed, $again);
        self::assertSame('Wren II', $renamed->name);
        self::assertNull($after);
    }

    public function testTheStoreRefusesANewSheetWhoseIdentifierIsTaken(): void
    {
        $store = new InMemorySheetStore();
        $store->save(new CharacterSheet('sheet-1', 'member-1', 'lanterns', 'Wren'));

        $this->expectException(SheetConflict::class);
        $this->expectExceptionMessageIsOrContains('The sheet sheet-1 changed since it was read.');

        $store->save(new CharacterSheet('sheet-1', 'member-2', 'lanterns', 'Other'));
    }

    public function testTheStoreRefusesAStaleSheet(): void
    {
        $store = new InMemorySheetStore();
        $kept = $store->save(new CharacterSheet('sheet-1', 'member-1', 'lanterns', 'Wren'));
        $store->save($kept->with(name: 'Wren II'));

        $this->expectException(SheetConflict::class);

        $store->save($kept->with(name: 'Wren III'));
    }

    public function testTheStoreRefusesToEraseAStaleSheet(): void
    {
        $store = new InMemorySheetStore();
        $kept = $store->save(new CharacterSheet('sheet-1', 'member-1', 'lanterns', 'Wren'));
        $store->save($kept->with(name: 'Wren II'));

        try {
            $store->delete($kept);
            self::fail('A stale sheet is erased.');
        } catch (SheetConflict) {
            self::assertNotNull($store->sheet('sheet-1'));
        }
    }

    public function testTheStoreRefusesToEraseASheetItDoesNotHold(): void
    {
        $this->expectException(SheetConflict::class);

        new InMemorySheetStore()->delete(new CharacterSheet('sheet-1', 'member-1', 'lanterns', 'Wren'));
    }
}
