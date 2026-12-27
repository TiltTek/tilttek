<?php

declare(strict_types=1);

namespace Tilttek\GameCatalog\Tests\Unit\Import;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\GameCatalog\CollectionStatus;
use Tilttek\GameCatalog\Details;
use Tilttek\GameCatalog\Entry;
use Tilttek\GameCatalog\ExternalId;
use Tilttek\GameCatalog\GameKind;
use Tilttek\GameCatalog\Import\CollectionFile;
use Tilttek\GameCatalog\Import\CollectionImport;
use Tilttek\GameCatalog\Import\CollectionImporter;
use Tilttek\GameCatalog\Import\CollectionItem;
use Tilttek\GameCatalog\Import\CollectionRow;
use Tilttek\GameCatalog\Import\RowError;
use Tilttek\GameCatalog\Origin;
use Tilttek\GameCatalog\Store\InMemoryCatalogStore;

#[CoversClass(CollectionImporter::class)]
#[CoversClass(CollectionImport::class)]
#[CoversClass(CollectionItem::class)]
final class CollectionImporterTest extends TestCase
{
    public function testTheRolePlayingGamesOfTheCatalogueAreImported(): void
    {
        $store = new InMemoryCatalogStore();
        $store->save(new Entry('rpg', new Details('Lanterns', kind: GameKind::RolePlaying), Origin::manual(), [ExternalId::rpgGeek(1), ExternalId::wikidata('Q1')]));
        $store->save(new Entry('board', new Details('Tide'), Origin::manual(), [ExternalId::boardGameGeek(2)]));
        $store->save(new Entry('hidden', new Details('Gone', kind: GameKind::RolePlaying), Origin::manual(), [ExternalId::rpgGeek(3)], hidden: true));
        $store->save(new Entry('other', new Details('Ebb', kind: GameKind::RolePlaying), Origin::manual(), [ExternalId::rpgGeek(5)]));

        $errors = [new RowError(9, 'Bad.')];
        $file = new CollectionFile([
            new CollectionRow(2, ExternalId::rpgGeek(1), [CollectionStatus::Owned], null, 4),
            new CollectionRow(3, ExternalId::boardGameGeek(2), [CollectionStatus::Owned], null, null),
            new CollectionRow(4, ExternalId::rpgGeek(3), [], null, null),
            new CollectionRow(5, ExternalId::rpgGeek(4), [], null, null),
            new CollectionRow(6, ExternalId::wikidata('Q1'), [CollectionStatus::Wishlist], 1, null),
            new CollectionRow(7, ExternalId::rpgGeek(5), [CollectionStatus::Wishlist], 2, 0),
        ], $errors, 3);

        $import = new CollectionImporter($store)->import($file);

        self::assertSame(['rpg', 'other'], array_map(static fn (CollectionItem $item): string => $item->entry, $import->items));
        self::assertSame([CollectionStatus::Owned, CollectionStatus::Wishlist], $import->items[0]->statuses);
        self::assertSame(1, $import->items[0]->priority);
        self::assertSame(4, $import->items[0]->plays);
        self::assertSame(2, $import->items[1]->priority);
        self::assertSame(0, $import->items[1]->plays);
        self::assertSame(['rpggeek:3', 'rpggeek:4'], array_map(static fn (ExternalId $id): string => $id->key(), $import->unmatched));
        self::assertSame(['boardgamegeek:2'], array_map(static fn (ExternalId $id): string => $id->key(), $import->otherKinds));
        self::assertSame(1, $import->duplicates);
        self::assertSame($file, $import->file);
        self::assertSame($errors, $import->file->errors);
        self::assertSame(3, $import->file->moreErrors);

        $all = new CollectionImporter($store)->import($file, [GameKind::Board, GameKind::RolePlaying]);
        self::assertSame(['rpg', 'board', 'other'], array_map(static fn (CollectionItem $item): string => $item->entry, $all->items));
        self::assertSame([], $all->otherKinds);
    }

    /**
     * @return iterable<string, array{list<CollectionRow>, list<CollectionStatus>, ?int, ?int}>
     */
    public static function copies(): iterable
    {
        $row = static fn (array $statuses, ?int $priority = null, ?int $plays = null): CollectionRow => new CollectionRow(2, ExternalId::rpgGeek(1), $statuses, $priority, $plays);

        yield 'one kept, one for trade' => [[$row([CollectionStatus::Owned, CollectionStatus::ForTrade]), $row([CollectionStatus::Owned])], [CollectionStatus::Owned, CollectionStatus::ForTrade], null, null];
        yield 'one sold, one kept' => [[$row([CollectionStatus::PreviouslyOwned]), $row([CollectionStatus::Owned])], [CollectionStatus::Owned], null, null];
        yield 'one kept, one sold' => [[$row([CollectionStatus::Owned]), $row([CollectionStatus::PreviouslyOwned])], [CollectionStatus::Owned], null, null];
        yield 'both sold' => [[$row([CollectionStatus::PreviouslyOwned]), $row([CollectionStatus::PreviouslyOwned])], [CollectionStatus::PreviouslyOwned], null, null];
        yield 'the most plays' => [[$row([], null, 12), $row([], null, 0), $row([], null, 3)], [], null, 12];
        yield 'plays on the second row only' => [[$row([]), $row([], null, 0)], [], null, 0];
        yield 'the highest priority' => [[$row([CollectionStatus::WantToBuy], 4), $row([CollectionStatus::Wishlist], 2), $row([])], [CollectionStatus::WantToBuy, CollectionStatus::Wishlist], 2, null];
    }

    /**
     * @param list<CollectionRow>    $rows
     * @param list<CollectionStatus> $statuses
     */
    #[DataProvider('copies')]
    public function testTheCopiesOfAGameMakeOneItem(array $rows, array $statuses, ?int $priority, ?int $plays): void
    {
        $store = new InMemoryCatalogStore();
        $store->save(new Entry('rpg', new Details('Lanterns', kind: GameKind::RolePlaying), Origin::manual(), [ExternalId::rpgGeek(1)]));

        $import = new CollectionImporter($store)->import(new CollectionFile($rows));

        self::assertEquals([new CollectionItem('rpg', $statuses, $priority, $plays)], $import->items);
        // No plays given is not 0 played, and `assertEquals()` takes one for the other.
        self::assertSame([$priority, $plays], [$import->items[0]->priority, $import->items[0]->plays]);
        self::assertSame(\count($rows) - 1, $import->duplicates);
    }

    public function testAGameLeftOutIsNamedOnce(): void
    {
        $store = new InMemoryCatalogStore();
        $store->save(new Entry('board', new Details('Tide'), Origin::manual(), [ExternalId::boardGameGeek(2)]));

        $row = static fn (int $id): CollectionRow => new CollectionRow(2, ExternalId::boardGameGeek($id), [CollectionStatus::Owned], null, null);

        $import = new CollectionImporter($store)->import(new CollectionFile([$row(2), $row(9), $row(2), $row(9)]));

        self::assertEquals([[ExternalId::boardGameGeek(9)], [ExternalId::boardGameGeek(2)], 0], [$import->unmatched, $import->otherKinds, $import->duplicates]);
    }
}
