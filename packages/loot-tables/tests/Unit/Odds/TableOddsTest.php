<?php

declare(strict_types=1);

namespace Tilttek\LootTables\Tests\Unit\Odds;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LootTables\Exception\InvalidLoot;
use Tilttek\LootTables\LootEntry;
use Tilttek\LootTables\LootTable;
use Tilttek\LootTables\Odds\ObjectOdds;
use Tilttek\LootTables\Odds\TableOdds;
use Tilttek\LootTables\Tests\Unit\Fixture\Loot;

#[CoversClass(TableOdds::class)]
#[CoversClass(ObjectOdds::class)]
final class TableOddsTest extends TestCase
{
    public function testFacesOfTheSameNameAreOneObject(): void
    {
        $odds = TableOdds::of($this->chest());

        self::assertSame([['Potion', 4, 6], ['Key', 1, 6], ['Gem', 1, 6]], array_map(static fn (ObjectOdds $object): array => [$object->name, $object->faces, $object->sides], $odds->objects));
        self::assertEqualsWithDelta(4 / 6, $odds->objects[0]->chance(), 1e-12);
        self::assertSame('chest', $odds->table->key);
    }

    /**
     * The example of the birthday problem: four faces of six give a potion, so two chests give the same object 18
     * times in 36, though each face is as likely as any other.
     */
    public function testTwoChestsGiveTheSameObjectOnceInTwo(): void
    {
        self::assertEqualsWithDelta(18 / 36, TableOdds::of($this->chest())->repeatChance(2), 1e-12);
    }

    public function testTheBirthdayProblemOfAFairTable(): void
    {
        $odds = TableOdds::of(Loot::table('days', 365));

        self::assertEqualsWithDelta(0.5072972343239857, $odds->repeatChance(23), 1e-12);
        self::assertEqualsWithDelta(1 / 365, $odds->repeatChance(2), 1e-12);
        self::assertEqualsWithDelta(1 - (364 / 365) * (363 / 365), $odds->repeatChance(3), 1e-12);
    }

    public function testThreeRollsOfAnUnevenTable(): void
    {
        // A on 2 faces, B on 1, C on 1, of a d4: three different objects come in 3! × (2 × 1 × 1) ways of 64.
        $table = new LootTable('t', 'T', [new LootEntry('a1', 'A'), new LootEntry('a2', 'A'), new LootEntry('b', 'B'), new LootEntry('c', 'C')]);

        self::assertEqualsWithDelta(1 - 12 / 64, TableOdds::of($table)->repeatChance(3), 1e-12);
    }

    public function testOneRollNeverRepeats(): void
    {
        self::assertSame(0.0, TableOdds::of(Loot::table('t', 10))->repeatChance(1));
    }

    public function testMoreRollsThanObjectsAlwaysRepeat(): void
    {
        $odds = TableOdds::of($this->chest());

        self::assertSame(1.0, $odds->repeatChance(4));
        self::assertSame(1.0, $odds->repeatChance(1000));
        self::assertLessThan(1.0, $odds->repeatChance(3));
        // Three different objects: 3! orders of potion (4 faces), key (1) and gem (1), out of 6³.
        self::assertEqualsWithDelta(1 - 6 * 4 / 216, $odds->repeatChance(3), 1e-12);
    }

    public function testAsManyRollsAsTheFacesOfAThousand(): void
    {
        $odds = TableOdds::of(Loot::table('big', 1000));

        self::assertEqualsWithDelta(1.0, $odds->repeatChance(1000), 1e-12);
        self::assertGreaterThan(0.99, $odds->repeatChance(100));
    }

    public function testTextsNamedLikeNumbersAreObjectsToo(): void
    {
        $odds = TableOdds::of(LootTable::ofTexts('n', 'Numbers', ['1', '1', '2']));

        self::assertSame(['1', '2'], array_map(static fn (ObjectOdds $object): string => $object->name, $odds->objects));
    }

    public function testNoRoll(): void
    {
        $this->expectException(InvalidLoot::class);
        $this->expectExceptionMessageIsOrContains('A chance of repeat is computed for 1 to 1000 rolls; 0 are asked.');

        TableOdds::of($this->chest())->repeatChance(0);
    }

    public function testTooManyRolls(): void
    {
        $this->expectException(InvalidLoot::class);
        $this->expectExceptionMessageIsOrContains('A chance of repeat is computed for 1 to 1000 rolls; 1001 are asked.');

        TableOdds::of($this->chest())->repeatChance(1001);
    }

    private function chest(): LootTable
    {
        return new LootTable('chest', 'Chest', [
            new LootEntry('potion-1', 'Potion'),
            new LootEntry('potion-2', 'Potion'),
            new LootEntry('key', 'Key'),
            new LootEntry('potion-3', 'Potion'),
            new LootEntry('gem', 'Gem'),
            new LootEntry('potion-4', 'Potion'),
        ]);
    }
}
