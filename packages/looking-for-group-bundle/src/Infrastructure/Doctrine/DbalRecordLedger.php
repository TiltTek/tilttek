<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Override;
use Phil\Listings\Exception\InvalidListing;
use Phil\Listings\ListingId;
use Phil\Listings\MemberId;
use Tilttek\LookingForGroupBundle\Domain\Contract\RecordLedger;
use Tilttek\LookingForGroupBundle\Domain\Exception\StoredRowUnreadable;
use Tilttek\LookingForGroupBundle\Domain\LedgerEntry;
use Tilttek\LookingForGroupBundle\Domain\RecordKind;

/**
 * Who wrote what, in `<prefix>ledger` of {@see LookingForGroupTables}, one row per post and per application. The role
 * of the application needs `SELECT`, `INSERT`, `UPDATE` and `DELETE` on the table.
 */
final readonly class DbalRecordLedger implements RecordLedger
{
    /** @var non-empty-literal-string */
    private string $table;

    public function __construct(
        private Connection $connection,
        string $prefix = LookingForGroupTables::DEFAULT_PREFIX,
    ) {
        $this->table = LookingForGroupTables::ledger($prefix);
    }

    #[Override]
    public function add(LedgerEntry $entry): bool
    {
        return StoredRows::insert($this->connection, $this->table, $this->key($entry) + $this->values($entry));
    }

    #[Override]
    public function record(LedgerEntry $entry): void
    {
        StoredRows::upsert($this->connection, $this->table, $this->key($entry), $this->values($entry));
    }

    #[Override]
    public function remove(RecordKind $kind, string $id): void
    {
        $this->connection->delete($this->table, ['kind' => $kind->value, 'id' => $id]);
    }

    #[Override]
    public function writtenBy(MemberId $author, RecordKind $kind, int $limit, string $after = ''): array
    {
        return $this->page('author = ? AND ', [$author->value], $kind, $limit, $after);
    }

    #[Override]
    public function posts(int $limit, string $after = ''): array
    {
        return $this->page('', [], RecordKind::Post, $limit, $after);
    }

    #[Override]
    public function applicationsTo(ListingId $listing, int $limit, string $after = ''): array
    {
        return $this->page('listing = ? AND ', [$listing->value], RecordKind::Application, $limit, $after);
    }

    #[Override]
    public function applicationsBefore(DateTimeImmutable $before, int $limit, string $after = ''): array
    {
        return $this->page('written_at < ? AND ', [StoredRows::writeInstant($before)], RecordKind::Application, $limit, $after);
    }

    /**
     * @return array{kind: string, id: string}
     */
    private function key(LedgerEntry $entry): array
    {
        return ['kind' => $entry->kind->value, 'id' => $entry->id];
    }

    /**
     * @return array{listing: string, author: string, written_at: string}
     */
    private function values(LedgerEntry $entry): array
    {
        return [
            'listing' => $entry->listing->value,
            'author' => $entry->author->value,
            'written_at' => StoredRows::writeInstant($entry->writtenAt),
        ];
    }

    /**
     * @param literal-string $condition
     * @param list<string>   $parameters
     *
     * @return list<LedgerEntry>
     */
    private function page(string $condition, array $parameters, RecordKind $kind, int $limit, string $after): array
    {
        $sql = $this->connection->getDatabasePlatform()->modifyLimitQuery(
            'SELECT id, listing, author, written_at FROM '.$this->table.' WHERE '.$condition.'kind = ? AND id > ? ORDER BY id',
            $limit,
        );

        return array_map(fn (array $row): LedgerEntry => $this->entryOf($kind, $row), $this->connection->fetchAllAssociative($sql, [...$parameters, $kind->value, $after]));
    }

    /**
     * @param array<string, mixed> $row
     */
    private function entryOf(RecordKind $kind, array $row): LedgerEntry
    {
        $t = $this->table;

        try {
            return new LedgerEntry(
                $kind,
                StoredRows::text($row, 'id', $t),
                ListingId::of(StoredRows::text($row, 'listing', $t)),
                MemberId::of(StoredRows::text($row, 'author', $t)),
                StoredRows::instant($row, 'written_at', $t),
            );
        } catch (InvalidListing $invalidListing) {
            throw StoredRowUnreadable::row($t, $invalidListing);
        }
    }
}
