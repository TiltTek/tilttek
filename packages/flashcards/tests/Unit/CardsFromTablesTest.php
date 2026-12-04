<?php

declare(strict_types=1);

namespace Tilttek\Flashcards\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Flashcards\CardKind;
use Tilttek\Flashcards\CardsFromTables;
use Tilttek\Flashcards\Direction;
use Tilttek\Flashcards\Exception\InvalidFlashcard;
use Tilttek\Flashcards\Flashcard;
use Tilttek\Flashcards\Tests\Unit\Fixture\Material;
use Tilttek\ReferenceTables\Cell;
use Tilttek\ReferenceTables\Column;
use Tilttek\ReferenceTables\ColumnKind;
use Tilttek\ReferenceTables\Lookup;
use Tilttek\ReferenceTables\ReferenceTable;
use Tilttek\ReferenceTables\Row;
use Tilttek\RpgSystems\Translations;

#[CoversClass(CardsFromTables::class)]
final class CardsFromTablesTest extends TestCase
{
    /**
     * @param list<Flashcard> $cards
     *
     * @return list<string>
     */
    private function ids(array $cards): array
    {
        return array_map(static fn (Flashcard $card): string => $card->id, $cards);
    }

    public function testARowNamedByItsLabelColumnGivesACard(): void
    {
        $cards = new CardsFromTables()->cards(Material::armor(), 'ac', 'name');

        self::assertSame(['table/lanterns/armor/padded/ac', 'table/lanterns/armor/plate/ac'], $this->ids($cards));

        [$padded, $plate] = $cards;

        self::assertSame(CardKind::TableRow, $padded->kind);
        self::assertSame('Armor — Padded', $padded->front());
        self::assertSame('Armure — Matelassée', $padded->front('fr'));
        self::assertSame('11', $padded->back());
        self::assertSame('11', $padded->back('fr'));
        self::assertSame(['en', 'fr'], $padded->back->locales());
        self::assertSame('Armure — Plate', $plate->front('fr'));
        self::assertSame('18', $plate->back());
        self::assertSame('Armory', $padded->provenance->title);
        self::assertSame('equipment', $padded->category);
        self::assertSame('lanterns', $padded->system);
        self::assertSame('p. 145', $padded->page);
    }

    public function testARowWithoutTheCellAskedGivesNoCard(): void
    {
        $cards = new CardsFromTables()->cards(Material::armor(), 'note', 'name');

        self::assertSame(['table/lanterns/armor/padded/note'], $this->ids($cards));
        self::assertSame('Bruyante', $cards[0]->back('fr'));
        self::assertSame('Noisy', $cards[0]->back());
    }

    public function testARowWithoutTheCellOfItsNameDoesNotStopTheNextOnes(): void
    {
        $table = new ReferenceTable(
            'armor',
            Material::text('Armor'),
            Material::source(),
            [new Column('name', Material::text('Name')), new Column('ac', Material::text('Armor class'), ColumnKind::Number)],
            Lookup::Key,
            [
                Row::keyed('shield', ['ac' => Cell::number(2)]),
                Row::keyed('plate', ['name' => Cell::text(Material::text('Plate')), 'ac' => Cell::number(18)]),
            ],
        );

        self::assertSame(['table/-/armor/plate/ac'], $this->ids(new CardsFromTables()->cards($table, 'ac', 'name')));
    }

    public function testTheFrontHoldsEveryLanguageOfTheNameAndOfTheTable(): void
    {
        $table = new ReferenceTable(
            'armor',
            Material::text('Armor'),
            Material::source(),
            [new Column('name', Material::text('Name')), new Column('ac', Material::text('Armor class'), ColumnKind::Number)],
            Lookup::Key,
            [Row::keyed('padded', ['name' => Cell::text(Translations::of(['en' => 'Padded', 'fr' => 'Matelassée', 'de' => 'Gepolstert'])), 'ac' => Cell::number(11)])],
        );

        $card = new CardsFromTables()->cards($table, 'ac', 'name')[0];

        self::assertSame(['en', 'fr', 'de'], $card->front->locales());
        self::assertSame('Armor — Gepolstert', $card->front('de'));
    }

    public function testWithoutALabelColumnTheRowIsNamedByItsKey(): void
    {
        $cards = new CardsFromTables()->cards(Material::armor(), 'ac');

        self::assertSame(['table/lanterns/armor/padded/ac', 'table/lanterns/armor/plate/ac', 'table/lanterns/armor/shield/ac'], $this->ids($cards));
        self::assertSame('Armor — shield', $cards[2]->front());
        self::assertSame('Armure — shield', $cards[2]->front('fr'));
    }

    public function testARangedRowIsNamedByItsRange(): void
    {
        $cards = new CardsFromTables()->cards(Material::reaction(), 'result');

        self::assertSame(['table/-/reaction/2..5/result', 'table/-/reaction/6..12/result'], $this->ids($cards));
        self::assertSame('Reaction — 2–5', $cards[0]->front());
        self::assertSame('Hostile', $cards[0]->back('fr'));
        self::assertNull($cards[0]->system);
        self::assertNull($cards[0]->category);
        self::assertNull($cards[0]->page);
    }

    public function testADiceCellGivesItsNotation(): void
    {
        $cards = new CardsFromTables()->cards(Material::reaction(), 'dice', 'result');

        self::assertSame(['table/-/reaction/2..5/dice'], $this->ids($cards));
        self::assertSame('Reaction — Hostile', $cards[0]->front());
        self::assertSame('1d4+1', $cards[0]->back());
    }

    public function testTheDirectionGivesForwardReverseOrBoth(): void
    {
        $tables = new CardsFromTables();

        self::assertSame(['table/lanterns/armor/padded/ac~reverse', 'table/lanterns/armor/plate/ac~reverse'], $this->ids($tables->cards(Material::armor(), 'ac', 'name', Direction::Reverse)));
        self::assertSame([
            'table/lanterns/armor/padded/ac',
            'table/lanterns/armor/padded/ac~reverse',
            'table/lanterns/armor/plate/ac',
            'table/lanterns/armor/plate/ac~reverse',
        ], $this->ids($tables->cards(Material::armor(), 'ac', 'name', Direction::Both)));
        self::assertSame('Armor — Plate', $tables->cards(Material::armor(), 'ac', 'name', Direction::Reverse)[1]->back());
    }

    public function testAnUnknownAnswerColumnIsRefused(): void
    {
        $this->expectException(InvalidFlashcard::class);
        $this->expectExceptionMessageIsOrContains('The table "armor" has no column "cost".');

        new CardsFromTables()->cards(Material::armor(), 'cost');
    }

    public function testAnUnknownLabelColumnIsRefused(): void
    {
        $this->expectException(InvalidFlashcard::class);
        $this->expectExceptionMessageIsOrContains('The label column "cost" of the table "armor" must be one of its columns, other than "ac".');

        new CardsFromTables()->cards(Material::armor(), 'ac', 'cost');
    }

    public function testTheAnswerColumnCannotLabelTheRow(): void
    {
        $this->expectException(InvalidFlashcard::class);
        $this->expectExceptionMessageIsOrContains('The label column "ac" of the table "armor"');

        new CardsFromTables()->cards(Material::armor(), 'ac', 'ac');
    }

    public function testAFrontLongerThanATextHoldsIsRefused(): void
    {
        $table = new ReferenceTable(
            'long',
            Material::text(str_repeat('n', 3_000)),
            Material::source(),
            [new Column('name', Material::text('Name')), new Column('text', Material::text('Text'))],
            Lookup::Key,
            [Row::keyed('one', ['name' => Cell::text(Material::text(str_repeat('m', 1_000))), 'text' => Cell::text(Material::text('T'))])],
        );

        $this->expectException(InvalidFlashcard::class);
        $this->expectExceptionMessageIsOrContains('The front of a card of the table "long" in "en" is longer than 4000 characters.');

        new CardsFromTables()->cards($table, 'text', 'name');
    }
}
