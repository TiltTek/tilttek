<?php

declare(strict_types=1);

namespace Tilttek\LootTables\Tests\Unit\Odds;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LootTables\Exception\InvalidLoot;
use Tilttek\LootTables\LootBox;
use Tilttek\LootTables\LootTable;
use Tilttek\LootTables\Odds\BoxOdds;
use Tilttek\LootTables\Odds\TableOdds;
use Tilttek\LootTables\Odds\TableRepeat;
use Tilttek\LootTables\Tests\Unit\Fixture\Loot;

#[CoversClass(BoxOdds::class)]
#[CoversClass(TableRepeat::class)]
final class BoxOddsTest extends TestCase
{
    public function testEachTableOnceWithItsRollsOverThePurchase(): void
    {
        $rings = Loot::table('rings', 6);
        $hats = Loot::table('hats', 20);
        $box = new LootBox('box', 'The box', [$rings, $hats, $rings]);

        $odds = BoxOdds::of($box, 3);

        self::assertSame($box, $odds->box);
        self::assertSame(3, $odds->boxes);
        self::assertSame([[$rings, 6], [$hats, 3]], array_map(static fn (TableRepeat $table): array => [$table->odds->table, $table->draws], $odds->tables));
        self::assertSame(TableOdds::of($rings)->repeatChance(6), $odds->tables[0]->chance);
        self::assertSame(TableOdds::of($hats)->repeatChance(3), $odds->tables[1]->chance);
        self::assertEqualsWithDelta(1 - (1 - $odds->tables[0]->chance) * (1 - $odds->tables[1]->chance), $odds->anyRepeat(), 1e-12);
    }

    public function testOneBoxByDefault(): void
    {
        $odds = BoxOdds::of(new LootBox('box', 'The box', [Loot::table('rings', 6), Loot::table('hats', 4)]));

        self::assertSame(1, $odds->boxes);
        self::assertSame([0.0, 0.0], array_map(static fn (TableRepeat $table): float => $table->chance, $odds->tables));
        self::assertSame(0.0, $odds->anyRepeat());
    }

    public function testTwoTablesOfTheSameKeyAreTwoTables(): void
    {
        $one = Loot::table('rings', 6);
        $other = new LootTable('rings', 'Rings', Loot::table('other', 6)->entries);

        self::assertCount(2, BoxOdds::of(new LootBox('box', 'The box', [$one, $other]))->tables);
    }

    public function testAHundredBoxesOfTenTables(): void
    {
        $table = Loot::table('rings', 6);
        $odds = BoxOdds::of(new LootBox('box', 'The box', array_fill(0, 10, $table)), 100);

        self::assertSame(1000, $odds->tables[0]->draws);
        self::assertSame(1.0, $odds->anyRepeat());
    }

    public function testNoBox(): void
    {
        $this->expectException(InvalidLoot::class);
        $this->expectExceptionMessageIsOrContains('The odds of a purchase are shown for 1 to 100 boxes; 0 are asked.');

        BoxOdds::of(Loot::box([6]), 0);
    }

    public function testTooManyBoxes(): void
    {
        $this->expectException(InvalidLoot::class);
        $this->expectExceptionMessageIsOrContains('The odds of a purchase are shown for 1 to 100 boxes; 101 are asked.');

        BoxOdds::of(Loot::box([6]), 101);
    }
}
