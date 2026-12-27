<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Unit\Application;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\GameCatalog\Contract\CatalogStore;
use Tilttek\GameCatalog\Details;
use Tilttek\GameCatalog\Exception\InvalidCollectionFile;
use Tilttek\GameCatalog\ExternalId;
use Tilttek\GameCatalog\GameKind;
use Tilttek\GameCatalog\IdentifierScheme;
use Tilttek\GameCatalog\Import\CollectionImporter;
use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\CopyStatus;
use Tilttek\GameShelf\ImportMode;
use Tilttek\GameShelf\Note;
use Tilttek\GameShelf\Shelf;
use Tilttek\GameShelfBundle\Application\CollectionImports;
use Tilttek\GameShelfBundle\Application\ImportReport;
use Tilttek\GameShelfBundle\Application\SyncRefusal;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Database;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Site;

#[CoversClass(CollectionImports::class)]
#[CoversClass(ImportReport::class)]
final class CollectionImportsTest extends TestCase
{
    private Site $site;

    #[Override]
    protected function setUp(): void
    {
        $this->site = new Site(Database::sqlite());
        // Chess was imported before; the box of the old game was placed by hand.
        $this->site->rows->save(new Shelf('ada', [new Copy('chess', 'chess', imported: true), new Copy('box', 'old')]));
    }

    private function import(string $contents, ImportMode $mode = ImportMode::Synchronize, IdentifierScheme $database = IdentifierScheme::BoardGameGeek): ImportReport
    {
        return $this->imports()->import('ada', $contents, $database, $mode);
    }

    /**
     * @param list<GameKind>|null $kinds
     */
    private function imports(?array $kinds = null): CollectionImports
    {
        return new CollectionImports($this->site->shelves, new CollectionImporter($this->site->games), $kinds ?? GameKind::cases());
    }

    /**
     * @return list<CopyStatus>|null
     */
    private function statuses(string $copy): ?array
    {
        return $this->site->rows->shelf('ada')->copy($copy)?->statuses;
    }

    /**
     * @return iterable<string, array{0: string, 1?: int}>
     */
    public static function complete(): iterable
    {
        yield 'as exported' => ["objectid,own\n230802,1\n"];
        yield 'with a byte order mark' => ["\u{FEFF}objectid,own\n230802,1\n"];
        yield 'in capitals' => ["OBJECTID,OWN\n230802,1\n"];
        yield 'between quotes' => ["\"objectid\",\"own\"\n230802,1\n"];
        yield 'a byte order mark, then quotes' => ["\u{FEFF}\"own\",\"objectid\"\n1,230802\n"];
        yield 'with two copies of a game' => ["objectid,own\n230802,1\n230802,1\n", 2];
        yield 'with the line ends of Windows' => ["objectid,own\r\n230802,1\r\n"];
    }

    #[DataProvider('complete')]
    public function testAFileOfTheWholeCollectionMarksWhatItNoLongerNames(string $contents, int $rows = 1): void
    {
        $report = $this->import($contents);

        self::assertSame([null, $rows, 1, 1], [$report->refusal, $report->rows, $report->copiesAdded, $report->previouslyOwned]);
        self::assertSame([[CopyStatus::PreviouslyOwned], [CopyStatus::Owned], [CopyStatus::Owned]], [$this->statuses('chess'), $this->statuses('box'), $this->statuses('azul')]);
    }

    /**
     * @return iterable<string, array{string, SyncRefusal}>
     */
    public static function unsafe(): iterable
    {
        yield 'a row that could not be read' => ["objectid,own\n230802,1\n171,maybe\n", SyncRefusal::PartlyRead];
        yield 'no column of the games owned' => ["objectid,prevowned,wanttoplay\n230802,1,0\n", SyncRefusal::NoOwnedColumn];
        yield 'the name of the column in another' => ["objectid,prevowned\n230802,1\n", SyncRefusal::NoOwnedColumn];
        yield 'nothing owned' => ["objectid,own,prevowned\n230802,0,1\n", SyncRefusal::NothingOwned];
        yield 'no row' => ["objectid,own\n", SyncRefusal::NothingOwned];
        yield 'rows unread and no column' => ["objectid,prevowned\n230802,1\n171,maybe\n", SyncRefusal::PartlyRead];
    }

    #[DataProvider('unsafe')]
    public function testAFileThatCannotSayWhatIsNoLongerOwnedIsOnlyAdded(string $contents, SyncRefusal $refusal): void
    {
        $report = $this->import($contents);

        self::assertSame([$refusal, 0], [$report->refusal, $report->previouslyOwned]);
        self::assertSame([CopyStatus::Owned], $this->statuses('chess'));
        self::assertSame($report->rows > 0, null !== $this->statuses('azul'));
        // Nothing is refused of a file that is only to be added.
        self::assertNull($this->import($contents, ImportMode::Add)->refusal);
    }

    public function testTheReportNamesAHundredOfEachAndCountsAll(): void
    {
        $lines = ['objectid,own,prevowned'];

        for ($number = 1; $number <= 101; ++$number) {
            $id = 5000 + $number;
            $this->site->catalog->add('both-'.$number, new Details('Both '.$number), [ExternalId::boardGameGeek($id)]);
            $lines[] = $id.',1,1';
            $lines[] = (9000 + $number).',1,0';
        }

        $lines = [...$lines, ...array_fill(0, 102, 'x,1,0')];

        $report = $this->import(implode("\n", $lines)."\n");

        self::assertSame([100, 101, 'both-1', 'both-100'], [\count($report->refused), $report->refusedCount, $report->refused[0], $report->refused[99]]);
        self::assertSame([100, 101], [\count($report->unmatched), $report->unmatchedCount]);
        self::assertSame(['boardgamegeek:9001', 'https://boardgamegeek.com/boardgame/9001'], [array_key_first($report->unmatched), $report->unmatched['boardgamegeek:9001'] ?? null]);
        self::assertSame([100, 102, 204, 303], [\count($report->badRows), $report->badRowsCount, $report->badRows[0], $report->badRows[99]]);
        self::assertSame([202, SyncRefusal::PartlyRead], [$report->rows, $report->refusal]);
    }

    public function testTheReportCountsWhatChanged(): void
    {
        $this->site->catalog->add('dread', new Details('Dread', kind: GameKind::RolePlaying), [ExternalId::boardGameGeek(77)]);
        $this->site->rows->save($this->site->rows->shelf('ada')->withNote(new Note('chess', plays: 12)));

        $contents = "objectid,own,fortrade,wishlist,wishlistpriority,numplays\n230802,0,0,1,2,4\n171,1,1,0,,0\n77,1,0,0,,0\n";

        $report = $this->imports([GameKind::Board])->import('ada', $contents, IdentifierScheme::BoardGameGeek, ImportMode::Add);

        self::assertSame(
            [3, 0, 1, 1, 0, 1, 0, 0, 0, 1, 0],
            [$report->rows, $report->copiesAdded, $report->copiesUpdated, $report->wishesAdded, $report->wishesUpdated, $report->playsUpdated, $report->unchanged, $report->previouslyOwned, $report->duplicates, $report->otherKinds, $report->unmatchedCount],
        );
        // The 0 of a member who logs no play elsewhere keeps the plays typed here.
        self::assertSame(12, $this->site->rows->shelf('ada')->note('chess')?->plays);
        self::assertSame(2, $this->import($contents, ImportMode::Add)->unchanged);
    }

    public function testTheRowsOfOneGameAreCounted(): void
    {
        // A catalogue that merged two pages of BoardGameGeek.
        $games = self::createStub(CatalogStore::class);
        $games->method('findByIdentifier')->willReturn('azul');
        $games->method('entry')->willReturn($this->site->catalog->get('azul'));

        $report = new CollectionImports($this->site->shelves, new CollectionImporter($games), GameKind::cases())->import('ada', "objectid,own\n1,1\n2,1\n3,1\n", IdentifierScheme::BoardGameGeek, ImportMode::Add);

        self::assertSame([3, 1, 2], [$report->rows, $report->copiesAdded, $report->duplicates]);
    }

    public function testAShelfChangedMeanwhileIsImportedAgain(): void
    {
        $this->site->store->before = [function (): void {
            $this->site->rows->save($this->site->rows->shelf('ada')->withoutCopy('box'));
        }];

        self::assertSame(1, $this->import("objectid,own\n230802,1\n")->copiesAdded);
        self::assertNull($this->statuses('box'));
    }

    public function testTheIdentifiersAreThoseOfTheDatabaseTheFileComesFrom(): void
    {
        self::assertSame([0, 1], [$this->import("objectid,own\n230802,1\n", ImportMode::Add, IdentifierScheme::RpgGeek)->copiesAdded, $this->import("objectid,own\n230802,1\n", ImportMode::Add)->copiesAdded]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function hostile(): iterable
    {
        yield 'empty' => [''];
        yield 'too heavy' => ["objectid,own\n".str_repeat("230802,1\n", 240_000)];
        yield 'too many rows' => ["objectid,own\n".str_repeat("230802,1\n", 20_001)];
        yield 'too many columns' => ['objectid,own'.str_repeat(',x', 100)."\n"];
        yield 'in UTF-16' => [mb_convert_encoding("objectid,own\n230802,1\n", 'UTF-16', 'UTF-8')];
        yield 'an image' => ["\x89PNG\r\n\x1A\n\0\0\0\rIHDR"];
    }

    #[DataProvider('hostile')]
    public function testAFileThatIsNoCollectionChangesNothing(string $contents): void
    {
        try {
            $this->import($contents);
            self::fail('The file is refused.');
        } catch (InvalidCollectionFile) {
            self::assertSame([1, 2], [$this->site->rows->shelf('ada')->version, \count($this->site->rows->shelf('ada')->copies())]);
        }
    }
}
