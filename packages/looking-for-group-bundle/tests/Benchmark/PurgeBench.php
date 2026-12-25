<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Benchmark;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Phil\Bench\Attribute\BeforeMethods;
use Phil\Bench\Attribute\Iterations;
use Phil\Bench\Attribute\Revs;
use Phil\Bench\Attribute\Warmup;
use Phil\Listings\ListingId;
use Phil\Listings\MemberId;
use Phil\Listings\ResponseId;
use Phil\MatchmakingBundle\Infrastructure\Memory\InMemoryPartnerListings;
use Symfony\Component\Clock\MockClock;
use Tilttek\LookingForGroup\ApplicationMessage;
use Tilttek\LookingForGroupBundle\Application\PostRecords;
use Tilttek\LookingForGroupBundle\Domain\LedgerEntry;
use Tilttek\LookingForGroupBundle\Domain\PurgeResult;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalApplicationMessages;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalRecordLedger;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalTableDetails;
use Tilttek\LookingForGroupBundle\Tests\Unit\Fixture\LookingForGroupDatabase;

/**
 * What the first purge of a busy site costs: 10 000 messages past their retention, in the tables of an SQLite database.
 */
#[BeforeMethods('fill')]
#[Revs(1)]
#[Iterations(3)]
#[Warmup(0)]
final class PurgeBench
{
    private ?PostRecords $records = null;

    public function fill(): void
    {
        $connection = LookingForGroupDatabase::connect();
        $messages = new DbalApplicationMessages($connection);
        $ledger = new DbalRecordLedger($connection);
        $written = new DateTimeImmutable('2026-01-01T12:00:00Z');
        $connection->transactional(static function (Connection $connection) use ($messages, $ledger, $written): void {
            for ($i = 1; $i <= 10_000; ++$i) {
                $response = ResponseId::of('R-'.$i);
                $ledger->record(LedgerEntry::application($response, ListingId::of('T-1'), MemberId::of('pl'), $written));
                $messages->save($response, ApplicationMessage::of('Hello'));
            }
        });
        $this->records = new PostRecords(new DbalTableDetails($connection), $messages, $ledger, new InMemoryPartnerListings(), new MockClock('2026-12-09T12:00:00Z'));
    }

    public function benchPurgeOfTenThousandMessages(): ?PurgeResult
    {
        return $this->records?->purge();
    }
}
