<?php

declare(strict_types=1);

namespace Tilttek\LootTables\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LootTables\Exception\InvalidLoot;
use Tilttek\LootTables\LootBox;
use Tilttek\LootTables\LootEntry;
use Tilttek\LootTables\LootTable;
use Tilttek\LootTables\Provenance;
use Tilttek\LootTables\Tests\Unit\Fixture\Loot;

#[CoversClass(LootBox::class)]
#[CoversClass(InvalidLoot::class)]
final class LootBoxTest extends TestCase
{
    public function testABoxRollsEachOfItsTablesWithItsOwnDie(): void
    {
        $headgear = Loot::table('headgear', 20);
        $rings = Loot::table('rings', 8);
        $box = new LootBox('mixed', 'Mixed box', [$headgear, $rings, $rings]);

        self::assertSame('mixed', $box->key);
        self::assertSame('Mixed box', $box->name);
        self::assertSame([$headgear, $rings, $rings], $box->tables);
        self::assertSame([20, 8, 8], $box->dice());
        self::assertSame('1d20, 1d8, 1d8', $box->pool()->canonical());
    }

    public function testTheFingerprintOfABoxIsThatOfAllItGives(): void
    {
        $box = Loot::box([6, 4]);
        $fingerprint = $box->fingerprint();
        $table = Loot::table('t1', 6);
        $entries = $table->entries;
        $changed = static fn (int $face, LootEntry $entry): LootBox => new LootBox('box', 'The box', [new LootTable('t1', 'T1', array_replace($entries, [$face - 1 => $entry])), Loot::table('t2', 4)]);
        $first = $entries[0];

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/D', $fingerprint);
        self::assertSame($fingerprint, Loot::box([6, 4])->fingerprint());
        self::assertSame($fingerprint, $changed(1, new LootEntry($first->key, $first->name, $first->image, $first->slot))->fingerprint());
        self::assertSame('6ec45ea0cee5906482475c3845c69fdde711e384414a230d88106c3f0e11beb8', $fingerprint);

        // Text as it is written, accents and slashes unescaped, and an entry without image nor slot as two nulls.
        $swords = new LootBox('epees', 'Boîte d’épées', [new LootTable('lames', 'Lames', [new LootEntry('courte', 'Épée courte', '/lames/courte.png', 'main'), new LootEntry('longue', 'Épée longue')])]);
        self::assertSame('1e6f96a2c62e4ea7bd8a238aa066687c6f888d3fa41a5ee5c567def7eaca594a', $swords->fingerprint());

        $others = [
            'another key of the box' => Loot::box([6, 4], 'other'),
            'another name of the box' => new LootBox('box', 'Another box', $box->tables),
            'the tables in another order' => new LootBox('box', 'The box', array_reverse($box->tables)),
            'another table' => Loot::box([6, 6]),
            'another name of a table' => new LootBox('box', 'The box', [new LootTable('t1', 'Other', $entries), Loot::table('t2', 4)]),
            'another key of an entry' => $changed(1, new LootEntry('other', $first->name, $first->image, $first->slot)),
            'another name of an entry' => $changed(1, new LootEntry($first->key, 'A sword', $first->image, $first->slot)),
            'another image of an entry' => $changed(1, new LootEntry($first->key, $first->name, '/other.png', $first->slot)),
            'no image' => $changed(1, new LootEntry($first->key, $first->name, null, $first->slot)),
            'another slot of an entry' => $changed(1, new LootEntry($first->key, $first->name, $first->image, 'head')),
            'no slot' => $changed(1, new LootEntry($first->key, $first->name, $first->image)),
            'the entries in another order' => new LootBox('box', 'The box', [new LootTable('t1', 'T1', array_reverse($entries)), Loot::table('t2', 4)]),
        ];

        foreach ($others as $case => $other) {
            self::assertNotSame($fingerprint, $other->fingerprint(), $case);
        }
    }

    public function testTheProvenanceOfItsTablesLeavesTheFingerprintAlone(): void
    {
        $table = Loot::table('t1', 6);
        $traced = new LootTable('t1', 'T1', $table->entries, new Provenance('CC-BY-4.0', 'Rings of the Realm'));

        self::assertSame(new LootBox('box', 'The box', [$table])->fingerprint(), new LootBox('box', 'The box', [$traced])->fingerprint());
    }

    public function testTheLicencesOfItsTablesAndTheTablesStillToTrace(): void
    {
        $rings = Loot::table('rings', 6);
        $cc = new LootTable('hats', 'Hats', Loot::table('hats', 4)->entries, new Provenance('CC-BY-4.0', 'Hats of the Realm'));
        $ours = new LootTable('cups', 'Cups', Loot::table('cups', 4)->entries, new Provenance('1', 'Our own'));
        $alsoCc = new LootTable('mugs', 'Mugs', Loot::table('mugs', 4)->entries, new Provenance('CC-BY-4.0', 'Mugs of the Realm'));
        $boots = Loot::table('boots', 8);
        $box = new LootBox('box', 'The box', [$rings, $cc, $rings, $ours, $alsoCc, $cc, $boots]);

        self::assertSame(['CC-BY-4.0', '1'], $box->licences());
        self::assertSame([$rings, $boots], $box->unattributed());
        self::assertSame([], new LootBox('box', 'The box', [$rings])->licences());
        self::assertSame([], new LootBox('box', 'The box', [$cc])->unattributed());
    }

    public function testABoxOfOneTable(): void
    {
        $table = LootTable::ofTexts('epitaphs', 'Epitaphs', ['Here lies a hero.', 'Gone fishing.']);
        $box = LootBox::single($table);

        self::assertSame('epitaphs', $box->key);
        self::assertSame('Epitaphs', $box->name);
        self::assertSame([$table], $box->tables);
        self::assertSame('1d2', $box->pool()->canonical());
    }

    public function testTenTablesAtMost(): void
    {
        self::assertCount(10, Loot::box(array_fill(0, 10, 6))->tables);

        $this->expectException(InvalidLoot::class);
        $this->expectExceptionMessageIsOrContains('The box box has 11 tables; a box has 1 to 10.');

        Loot::box(array_fill(0, 11, 6));
    }

    public function testABoxWithoutATable(): void
    {
        $this->expectException(InvalidLoot::class);
        $this->expectExceptionMessageIsOrContains('The box empty has 0 tables; a box has 1 to 10.');

        new LootBox('empty', 'Empty', []);
    }

    public function testAKeyItRefuses(): void
    {
        $this->expectException(InvalidLoot::class);
        $this->expectExceptionMessageIsOrContains('"A box" is not the key of a box: 1 to 64 lowercase letters, digits, "_" or "-".');

        new LootBox('A box', 'A box', [Loot::table('rings', 6)]);
    }

    public function testTheNameOfABoxIsTwoHundredCharactersAtMost(): void
    {
        $this->expectException(InvalidLoot::class);
        $this->expectExceptionMessageIsOrContains('The name of the box rings is 1 to 200 characters of UTF-8, not blank.');

        new LootBox('rings', str_repeat('é', 201), [Loot::table('rings', 6)]);
    }
}
