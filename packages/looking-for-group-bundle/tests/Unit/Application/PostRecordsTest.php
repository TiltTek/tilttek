<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Application;

use Doctrine\DBAL\Connection;
use InvalidArgumentException;
use Phil\Listings\ListingId;
use Phil\Listings\MemberId;
use Phil\Listings\ResponseId;
use Phil\MatchmakingBundle\Domain\Contract\PartnerListings;
use Phil\MatchmakingBundle\Infrastructure\Memory\InMemoryPartnerListings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Clock\MockClock;
use Tilttek\LookingForGroup\ApplicationMessage;
use Tilttek\LookingForGroup\Memory\InMemoryApplicationMessages;
use Tilttek\LookingForGroup\Memory\InMemoryTableDetails;
use Tilttek\LookingForGroupBundle\Application\PostRecords;
use Tilttek\LookingForGroupBundle\Domain\LedgerEntry;
use Tilttek\LookingForGroupBundle\Domain\PurgeResult;
use Tilttek\LookingForGroupBundle\Domain\RecordKind;
use Tilttek\LookingForGroupBundle\Infrastructure\Memory\InMemoryLedger;
use Tilttek\LookingForGroupBundle\Tests\Unit\Fixture\BreakableMessages;
use Tilttek\LookingForGroupBundle\Tests\Unit\Fixture\Site;

#[CoversClass(PostRecords::class)]
#[CoversClass(LedgerEntry::class)]
#[CoversClass(PurgeResult::class)]
#[UsesNamespace('Tilttek\LookingForGroupBundle')]
#[UsesNamespace('Tilttek\LookingForGroup')]
final class PostRecordsTest extends TestCase
{
    /**
     * Pages hold 100 entries: one short, full, one more, and two full.
     */
    #[TestWith([0])]
    #[TestWith([1])]
    #[TestWith([99])]
    #[TestWith([100])]
    #[TestWith([101])]
    #[TestWith([200])]
    public function testEveryRecordOfAMemberIsReadThenForgottenPageByPage(int $count): void
    {
        [$records, $messages, $ledger] = $this->records();
        $member = MemberId::of('7');

        for ($i = 1; $i <= $count; ++$i) {
            // Digits only, which PHP turns into integer keys.
            $this->apply($records, $messages, (string) $i, 'T-1', '7');
        }

        $this->apply($records, $messages, 'other', 'T-1', '8');

        self::assertCount($count, $records->applicationsOf($member));

        $records->forgetMember($member);
        $records->forgetMember($member);

        self::assertCount($count, $messages->deleted);
        self::assertSame([], $records->applicationsOf($member));
        self::assertSame([], $ledger->writtenBy($member, RecordKind::Application, 1));
        self::assertCount(1, $records->applicationsOf(MemberId::of('8')));
    }

    public function testAMemberForgottenTakesTheMessagesTheyReceivedWithTheirPosts(): void
    {
        $site = Site::inMemory();
        $site->campaign('C-1', 'gm');
        $site->campaign('C-2', 'other');
        $site->apply('C-1', 'R-1', 'pl');
        $site->apply('C-2', 'R-2', 'pl');
        $site->apply('C-2', 'R-3', 'gm');

        $site->records->forgetMember(MemberId::of('gm'));

        self::assertNull($site->details->get(ListingId::of('C-1')));
        self::assertSame([null, 'I played twice.', null], [$site->message('R-1'), $site->message('R-2'), $site->message('R-3')]);
        self::assertSame(['C-2'], array_map(static fn (LedgerEntry $entry): string => $entry->id, $site->ledger->posts(10)));
        self::assertSame(['R-2'], $site->recordedApplicationsOf('pl'));
    }

    public function testAnErasureInterruptedIsFinishedByTheNext(): void
    {
        $site = Site::inMemory();
        $site->campaign('C-1');
        $site->apply('C-1', 'R-1', 'one');
        $site->apply('C-1', 'R-2', 'two');
        $site->messages->deletionThatBreaks = 'R-2';

        try {
            $site->records->forgetMember(MemberId::of('gm'));
            self::fail('The store of messages was down.');
        } catch (RuntimeException) {
            self::assertCount(1, $site->ledger->posts(10), 'The post stays in the ledger until its messages are gone.');
            self::assertSame(['R-2'], $site->recordedApplicationsOf('two'));
        }

        $site->messages->deletionThatBreaks = null;
        $site->records->forgetMember(MemberId::of('gm'));

        self::assertNull($site->message('R-2'));
        self::assertSame([], $site->ledger->posts(10));
    }

    public function testRecordsWithoutTheirTextAreLeftOutOfTheReading(): void
    {
        [$records] = $this->records();
        $records->posted(ListingId::of('T-1'), MemberId::of('gm'));
        $records->applied(ResponseId::of('R-1'), ListingId::of('T-1'), MemberId::of('gm'));

        self::assertSame([], $records->postsOf(MemberId::of('gm')));
        self::assertSame([], $records->applicationsOf(MemberId::of('gm')));
    }

    public function testAnIdentifierIsReservedOnce(): void
    {
        [$records] = $this->records();

        self::assertTrue($records->applied(ResponseId::of('R-1'), ListingId::of('T-1'), MemberId::of('one')));
        self::assertFalse($records->applied(ResponseId::of('R-1'), ListingId::of('T-1'), MemberId::of('two')));
    }

    public function testAnApplicationIsReadWithItsEntryAndItsMessage(): void
    {
        [$records, $messages] = $this->records();
        $this->apply($records, $messages, 'R-1', 'T-1', 'pl');
        [$entry, $message] = $records->applicationsOf(MemberId::of('pl'))['R-1'] ?? self::fail('The application is not read.');

        self::assertSame(['R-1', 'T-1', 'Hello'], [$entry->id, $entry->listing->value, $message->text]);
    }

    public function testAMessageIsPurgedOnceItsRetentionIsPassedAndNotAtTheLimit(): void
    {
        [$records, $messages, , $clock] = $this->records(30);
        $this->apply($records, $messages, 'R-1', 'T-1', 'pl');
        $clock->modify('+30 days');

        self::assertEquals(new PurgeResult(0, 0), $records->purge());

        $clock->modify('+1 second');

        self::assertEquals(new PurgeResult(0, 1), $records->purge());
        self::assertSame(['R-1'], $messages->deleted);
        self::assertEquals(new PurgeResult(0, 0), $records->purge());
    }

    public function testMessagesAreKeptHalfAYearByDefault(): void
    {
        [$records, $messages, , $clock] = $this->records();
        $this->apply($records, $messages, 'R-1', 'T-1', 'pl');
        $clock->modify('+180 days');

        self::assertSame(0, $records->purge()->messages);

        $clock->modify('+1 second');

        self::assertSame(1, $records->purge()->messages);
    }

    public function testThePurgeForgetsThePostsWhoseListingIsGone(): void
    {
        $listings = new InMemoryPartnerListings();
        $site = Site::inMemory();
        $site->campaign('C-1');

        $kept = $site->listings->get(ListingId::of('C-1'));
        self::assertNotNull($kept);
        $listings->save($kept);
        $site->campaign('C-2');
        $site->campaign('C-3');
        $site->apply('C-2', 'R-1');

        $records = new PostRecords($site->details, $site->messages, $site->ledger, $listings, $site->clock);

        self::assertEquals(new PurgeResult(2, 0), $records->purge());
        self::assertSame(['C-1'], array_map(static fn (LedgerEntry $entry): string => $entry->id, $site->ledger->posts(10)));
        self::assertNull($site->message('R-1'));
        self::assertNotNull($site->details->get(ListingId::of('C-1')));
        self::assertNull($site->details->get(ListingId::of('C-2')));
    }

    public function testAListingThatCannotBeReadDoesNotKeepTheMessagesPastTheirTerm(): void
    {
        $listings = self::createStub(PartnerListings::class);
        $listings->method('get')->willThrowException(new RuntimeException('Unreadable.'));
        [$records, $messages, , $clock] = $this->records(30, $listings);
        $records->posted(ListingId::of('T-1'), MemberId::of('gm'));
        $this->apply($records, $messages, 'R-1', 'T-1', 'pl');
        $clock->modify('+31 days');

        try {
            $records->purge();
            self::fail('The listing was read.');
        } catch (RuntimeException $runtimeException) {
            self::assertSame('Unreadable.', $runtimeException->getMessage());
            self::assertSame(['R-1'], $messages->deleted);
        }
    }

    #[TestWith([29])]
    #[TestWith([3_651])]
    public function testARetentionOutOfBoundsIsRefused(int $days): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('Messages are kept 30 to 3650 days; %d is out of bounds.', $days));

        $this->records($days);
    }

    public function testTheLongestRetentionIsTenYears(): void
    {
        [$records, $messages, , $clock] = $this->records(3_650);
        $this->apply($records, $messages, 'R-1', 'T-1', 'pl');
        $clock->modify('+3650 days');

        self::assertSame(0, $records->purge()->messages);
    }

    public function testNoTableKeepsTheNameOfAMemberErased(): void
    {
        $site = Site::onDoctrine();
        $site->campaign('C-1', 'zanzibar');
        $site->campaign('C-2', 'gm');
        $site->apply('C-1', 'R-1', 'pl', 'To zanzibar.');
        $site->apply('C-2', 'R-2', 'zanzibar', 'I am zanzibar.');

        self::assertNotSame([], $this->tablesNaming('zanzibar', $site->connection()));

        $site->records->forgetMember(MemberId::of('zanzibar'));

        self::assertSame([], $this->tablesNaming('zanzibar', $site->connection()));
    }

    /**
     * The tables of the bundle that hold the word in any column.
     *
     * @return list<string>
     */
    private function tablesNaming(string $word, Connection $connection): array
    {
        $found = [];

        foreach (['tilttek_lfg_details', 'tilttek_lfg_application_message', 'tilttek_lfg_ledger'] as $table) {
            foreach ($connection->fetchAllAssociative('SELECT * FROM '.$table) as $row) {
                if (str_contains(json_encode($row, \JSON_THROW_ON_ERROR), $word)) {
                    $found[] = $table;
                }
            }
        }

        return $found;
    }

    /**
     * @return array{PostRecords, BreakableMessages, InMemoryLedger, MockClock}
     */
    private function records(int $days = PostRecords::DEFAULT_RETENTION_DAYS, ?PartnerListings $listings = null): array
    {
        $messages = new BreakableMessages(new InMemoryApplicationMessages());
        $ledger = new InMemoryLedger();
        $clock = new MockClock('2026-12-09T12:00:00Z');

        return [new PostRecords(new InMemoryTableDetails(), $messages, $ledger, $listings ?? new InMemoryPartnerListings(), $clock, $days), $messages, $ledger, $clock];
    }

    private function apply(PostRecords $records, BreakableMessages $messages, string $response, string $listing, string $applicant): void
    {
        $records->applied(ResponseId::of($response), ListingId::of($listing), MemberId::of($applicant));
        $messages->save(ResponseId::of($response), ApplicationMessage::of('Hello'));
    }
}
