<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Application;

use Tilttek\GameCatalog\CollectionStatus;
use Tilttek\GameCatalog\Exception\InvalidCollectionFile;
use Tilttek\GameCatalog\ExternalId;
use Tilttek\GameCatalog\GameKind;
use Tilttek\GameCatalog\IdentifierScheme;
use Tilttek\GameCatalog\Import\CollectionFile;
use Tilttek\GameCatalog\Import\CollectionImporter;
use Tilttek\GameCatalog\Import\CollectionReader;
use Tilttek\GameCatalog\Import\CollectionRow;
use Tilttek\GameCatalog\Import\Columns;
use Tilttek\GameCatalog\Import\RowError;
use Tilttek\GameShelf\Exception\InvalidShelf;
use Tilttek\GameShelf\Exception\ShelfConflict;
use Tilttek\GameShelf\GameShelves;
use Tilttek\GameShelf\ImportMode;
use Tilttek\GameShelf\ShelfImport;

/**
 * Reads the collection file a member exported from BoardGameGeek or RPGGeek, and brings it to their shelf.
 *
 * A synchronization moves the games the file does not name to previously owned. It is made only from a file read whole,
 * that says which games are owned and owns one at least; any other file is added, and the report says why.
 */
final readonly class CollectionImports
{
    /**
     * @param list<GameKind> $kinds the kinds of games imported
     */
    public function __construct(
        private GameShelves $shelves,
        private CollectionImporter $importer,
        private array $kinds,
    ) {
    }

    /**
     * @param IdentifierScheme $database the one the file comes from: BoardGameGeek or RPGGeek
     *
     * @throws InvalidCollectionFile when the file cannot be read as a whole
     * @throws InvalidShelf          when the member is not an identifier
     * @throws ShelfConflict         when the shelf changed under each attempt
     */
    public function import(string $member, string $contents, IdentifierScheme $database, ImportMode $mode): ImportReport
    {
        $columns = Columns::geekExport($database);
        $file = new CollectionReader()->read($contents, $columns);
        $refusal = ImportMode::Synchronize === $mode ? $this->refusal($file, $contents, $columns) : null;
        $import = $this->importer->import($file, $this->kinds);
        $done = Attempts::run(fn (): ShelfImport => $this->shelves->import($member, $import, $refusal instanceof SyncRefusal ? ImportMode::Add : $mode));

        return new ImportReport(
            \count($file->rows),
            $done->copiesAdded,
            $done->copiesUpdated,
            $done->wishesAdded,
            $done->wishesUpdated,
            $done->playsUpdated,
            $done->unchanged,
            $done->copiesPreviouslyOwned,
            $import->duplicates,
            $refusal,
            \array_slice($done->refused, 0, ImportReport::NAMED),
            \count($done->refused),
            $this->pages(\array_slice($import->unmatched, 0, ImportReport::NAMED)),
            \count($import->unmatched),
            \count($import->otherKinds),
            // The reader keeps the first hundred errors itself.
            array_map(static fn (RowError $error): int => $error->line, $file->errors),
            \count($file->errors) + $file->moreErrors,
        );
    }

    private function refusal(CollectionFile $file, string $contents, Columns $columns): ?SyncRefusal
    {
        return match (true) {
            [] !== $file->errors || $file->moreErrors > 0 => SyncRefusal::PartlyRead,
            !$this->saysOwned($contents, $columns) => SyncRefusal::NoOwnedColumn,
            !array_any($file->rows, static fn (CollectionRow $row): bool => \in_array(CollectionStatus::Owned, $row->statuses, true)) => SyncRefusal::NothingOwned,
            default => null,
        };
    }

    /**
     * Whether the header names the column of the games owned: the reader takes a file without it, and reads none owned.
     */
    private function saysOwned(string $contents, Columns $columns): bool
    {
        $line = substr($contents, 0, strcspn($contents, "\r\n"));

        if (str_starts_with($line, "\u{FEFF}")) {
            $line = substr($line, 3);
        }

        $headers = array_map(static fn (?string $header): string => Columns::header((string) $header), str_getcsv($line, $columns->delimiter, '"', ''));

        return array_any($headers, static fn (string $header): bool => CollectionStatus::Owned === ($columns->statuses[$header] ?? null));
    }

    /**
     * @param list<ExternalId> $identifiers
     *
     * @return array<string, string>
     */
    private function pages(array $identifiers): array
    {
        $pages = [];

        foreach ($identifiers as $identifier) {
            $pages[$identifier->key()] = $identifier->link();
        }

        return $pages;
    }
}
