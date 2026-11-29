<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\CharacterSheet\Exception\InvalidSheet;
use Tilttek\CharacterSheet\Internal\Identifier;
use Tilttek\CharacterSheet\Internal\Text;
use Tilttek\CharacterSheet\Item;

#[CoversClass(Item::class)]
#[CoversClass(Identifier::class)]
#[CoversClass(Text::class)]
final class ItemTest extends TestCase
{
    public function testItHoldsAPieceOfEquipment(): void
    {
        $item = new Item('item-1', 'Chain mail', 1, false, ['armour' => 5, 'stealth' => -1]);
        $worn = $item->withEquipped(true);

        self::assertSame('item-1', $worn->id);
        self::assertSame('Chain mail', $worn->name);
        self::assertSame(1, $worn->quantity);
        self::assertTrue($worn->equipped);
        self::assertSame(['armour' => 5, 'stealth' => -1], $worn->bonuses);
        self::assertFalse($item->equipped);
        self::assertFalse($worn->withEquipped(false)->equipped);
    }

    public function testItHasDefaults(): void
    {
        $item = new Item('rope', 'Rope');

        self::assertSame(1, $item->quantity);
        self::assertFalse($item->equipped);
        self::assertSame([], $item->bonuses);
    }

    public function testItAcceptsItsLargestBounds(): void
    {
        $bonuses = [];
        foreach (range(1, Item::MAX_BONUSES) as $index) {
            $bonuses['s'.$index] = 0 === $index % 2 ? Item::MAX_BONUS : -Item::MAX_BONUS;
        }

        $item = new Item('I'.str_repeat('x', 127), str_repeat('é', 120), Item::MAX_QUANTITY, true, $bonuses);

        self::assertSame(10_000, $item->quantity);
        self::assertCount(16, $item->bonuses);
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2: int, 3: array<string, int>, 4: string}>
     */
    public static function refusals(): iterable
    {
        yield 'an empty identifier' => ['', 'Rope', 1, [], 'The identifier of an item is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.'];
        yield 'an identifier starting with a digit' => ['1rope', 'Rope', 1, [], 'The identifier of an item'];
        yield 'an identifier with an at sign' => ['rope@1', 'Rope', 1, [], 'The identifier of an item'];
        yield 'an identifier too long' => ['I'.str_repeat('x', 128), 'Rope', 1, [], 'The identifier of an item'];
        yield 'an identifier with a line break' => ["rope\n", 'Rope', 1, [], 'The identifier of an item'];
        yield 'an empty name' => ['rope', '', 1, [], 'The name of an item is 1 to 120 characters, without control characters or surrounding spaces.'];
        yield 'a name too long' => ['rope', str_repeat('a', 121), 1, [], 'The name of an item is 1 to 120'];
        yield 'a name with a control character' => ['rope', "Ro\u{0007}pe", 1, [], 'The name of an item is 1 to 120'];
        yield 'a name with a trailing line break' => ['rope', "Rope\n", 1, [], 'The name of an item is 1 to 120'];
        yield 'a name with surrounding spaces' => ['rope', ' Rope', 1, [], 'The name of an item is 1 to 120'];
        yield 'a quantity of 0' => ['rope', 'Rope', 0, [], 'The quantity of an item is 1 to 10000.'];
        yield 'a quantity too large' => ['rope', 'Rope', 10_001, [], 'The quantity of an item is 1 to 10000.'];
        yield 'a stat that is not a key' => ['rope', 'Rope', 1, ['Armour' => 1], 'The key of a stat "Armour" is 1 to 64 lowercase letters, digits or "_", not starting with a digit.'];
        yield 'a stat with a trailing line break' => ['rope', 'Rope', 1, ["armour\n" => 1], 'The key of a stat'];
        yield 'a stat too long' => ['rope', 'Rope', 1, [str_repeat('a', 65) => 1], 'The key of a stat'];
        yield 'a bonus too large' => ['rope', 'Rope', 1, ['armour' => 1_001], 'An item gives -1000 to 1000 to a stat.'];
        yield 'a bonus too low' => ['rope', 'Rope', 1, ['armour' => -1_001], 'An item gives -1000 to 1000 to a stat.'];
        yield 'too many stats' => ['rope', 'Rope', 1, array_fill_keys(array_map(static fn (int $index): string => 's'.$index, range(1, 17)), 1), 'An item gives to 16 stats at most.'];
    }

    /**
     * @param array<string, int> $bonuses
     */
    #[DataProvider('refusals')]
    public function testItRefusesAnItemOutOfItsShape(string $id, string $name, int $quantity, array $bonuses, string $message): void
    {
        $this->expectException(InvalidSheet::class);
        $this->expectExceptionMessageIsOrContains($message);

        new Item($id, $name, $quantity, false, $bonuses);
    }
}
