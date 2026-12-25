<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Infrastructure;

use Override;
use Phil\Listings\Exception\InvalidListing;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use Tilttek\LookingForGroupBundle\Domain\Exception\StoredRowUnreadable;
use Tilttek\LookingForGroupBundle\Domain\LedgerEntry;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalRecordLedger;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\LookingForGroupTables;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\StoredRows;
use Tilttek\LookingForGroupBundle\Tests\Unit\Fixture\LookingForGroupDatabase;

#[CoversClass(DbalRecordLedger::class)]
#[UsesClass(LedgerEntry::class)]
#[UsesClass(LookingForGroupTables::class)]
#[UsesClass(StoredRows::class)]
#[UsesClass(StoredRowUnreadable::class)]
final class DbalRecordLedgerTest extends RecordLedgerTestCase
{
    public function testThePrefixNamesTheTableAndTheInstantIsWrittenInUtc(): void
    {
        $connection = LookingForGroupDatabase::connect('app_');
        new DbalRecordLedger($connection, 'app_')->record($this->application('R-1', 'T-1', 'pl', '2026-12-09T07:00:00.750000-05:00'));

        self::assertSame(
            ['kind' => 'application', 'id' => 'R-1', 'listing' => 'T-1', 'author' => 'pl', 'written_at' => '2026-12-09 12:00:00'],
            $connection->fetchAssociative('SELECT kind, id, listing, author, written_at FROM app_ledger'),
        );
    }

    /**
     * @param array<string, string> $values
     */
    #[TestWith([['listing' => 'not an identifier']])]
    #[TestWith([['author' => '']])]
    public function testAnEntryTheBundleDidNotWriteIsRefused(array $values): void
    {
        $connection = LookingForGroupDatabase::connect();
        $ledger = new DbalRecordLedger($connection);
        $ledger->record($this->application('R-1', 'T-1', 'pl'));

        $connection->update('tilttek_lfg_ledger', $values);

        try {
            $ledger->applicationsBefore($this->application('R-2', 'T-1', 'pl', '2027-01-01T00:00:00Z')->writtenAt, 10);
            self::fail('A row the bundle did not write was read.');
        } catch (StoredRowUnreadable $storedRowUnreadable) {
            self::assertStringContainsString('tilttek_lfg_ledger', $storedRowUnreadable->getMessage());
            self::assertInstanceOf(InvalidListing::class, $storedRowUnreadable->getPrevious());
        }
    }

    #[Override]
    protected function ledger(): DbalRecordLedger
    {
        return new DbalRecordLedger(LookingForGroupDatabase::connect());
    }
}
