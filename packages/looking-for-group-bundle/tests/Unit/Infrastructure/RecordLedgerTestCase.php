<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use Phil\Listings\ListingId;
use Phil\Listings\MemberId;
use Phil\Listings\ResponseId;
use PHPUnit\Framework\TestCase;
use Tilttek\LookingForGroupBundle\Domain\Contract\RecordLedger;
use Tilttek\LookingForGroupBundle\Domain\LedgerEntry;
use Tilttek\LookingForGroupBundle\Domain\RecordKind;

/**
 * What every ledger does alike, in memory and on each database.
 */
abstract class RecordLedgerTestCase extends TestCase
{
    abstract protected function ledger(): RecordLedger;

    public function testAnEntryIsReadBackInUtc(): void
    {
        $ledger = $this->ledger();
        // 01:30 for the second time in Toronto, the night the clocks go back.
        $ledger->record($this->application('R-1', 'T-1', 'pl', '2026-11-01T01:30:00-05:00'));
        $ledger->record($this->post('T-1', 'gm', '2026-11-01T06:00:00Z'));

        $read = $ledger->writtenBy(MemberId::of('pl'), RecordKind::Application, 10);

        self::assertCount(1, $read);
        self::assertSame([RecordKind::Application, 'R-1', 'T-1', 'pl'], [$read[0]->kind, $read[0]->id, $read[0]->listing->value, $read[0]->author->value]);
        self::assertSame(new DateTimeImmutable('2026-11-01T06:30:00Z')->getTimestamp(), $read[0]->writtenAt->getTimestamp());
        self::assertSame(['T-1'], $this->ids($ledger->writtenBy(MemberId::of('gm'), RecordKind::Post, 10)));
        self::assertSame([], $ledger->writtenBy(MemberId::of('gm'), RecordKind::Application, 10));
    }

    public function testRecordingAgainReplacesAndAddingAgainRefuses(): void
    {
        $ledger = $this->ledger();

        self::assertTrue($ledger->add($this->application('R-1', 'T-1', 'one')));
        self::assertFalse($ledger->add($this->application('R-1', 'T-2', 'two')));
        self::assertSame(['R-1'], $this->ids($ledger->writtenBy(MemberId::of('one'), RecordKind::Application, 10)));

        $ledger->record($this->application('R-1', 'T-2', 'two'));

        self::assertSame([], $ledger->writtenBy(MemberId::of('one'), RecordKind::Application, 10));
        self::assertSame(['R-1'], $this->ids($ledger->applicationsTo(ListingId::of('T-2'), 10)));
        self::assertTrue($ledger->add($this->post('R-1', 'one')), 'A post may have the identifier of a response.');
    }

    public function testRemovingLeavesTheOtherKindAndMayRunTwice(): void
    {
        $ledger = $this->ledger();
        $ledger->record($this->application('X', 'T-1', 'pl'));
        $ledger->record($this->application('Y', 'T-1', 'pl'));
        $ledger->record($this->post('X', 'gm'));

        for ($time = 0; $time < 2; ++$time) {
            $ledger->remove(RecordKind::Application, 'X');

            self::assertSame(['Y'], $this->ids($ledger->applicationsTo(ListingId::of('T-1'), 10)));
            self::assertSame(['X'], $this->ids($ledger->posts(10)));
        }
    }

    /**
     * Upper and lower case, dashes, colons and digits: each database sorts them its way, and the pages still give every
     * entry once.
     */
    public function testPagesGiveEveryEntryOnceWhateverItsCharacters(): void
    {
        $ledger = $this->ledger();
        $identifiers = ['R-1', 'r-1', 'R:1', 'R_1', 'R.1', 'R1', '12', '9', 'a', 'B', 'Z-9', 'r1'];

        foreach ($identifiers as $identifier) {
            $ledger->record($this->application($identifier, 'T-1', 'pl'));
            $ledger->record($this->application('other-'.$identifier, 'T-2', 'other'));
            $ledger->record($this->post($identifier, 'pl'));
        }

        foreach ([1, 5, 12] as $limit) {
            $pages = [
                static fn (string $after): array => $ledger->writtenBy(MemberId::of('pl'), RecordKind::Application, $limit, $after),
                static fn (string $after): array => $ledger->applicationsTo(ListingId::of('T-1'), $limit, $after),
                static fn (string $after): array => $ledger->posts($limit, $after),
            ];

            foreach ($pages as $page) {
                $read = [];
                $after = '';

                do {
                    $entries = $page($after);
                    self::assertLessThanOrEqual($limit, \count($entries));

                    foreach ($entries as $entry) {
                        $read[] = $entry->id;
                        $after = $entry->id;
                    }
                } while ([] !== $entries);

                self::assertCount(12, $read);
                self::assertEqualsCanonicalizing($identifiers, $read);
            }
        }
    }

    public function testTheApplicationsBeforeAnInstantLeaveOutItsOwnSecondAndThePosts(): void
    {
        $ledger = $this->ledger();
        $ledger->record($this->application('R-1', 'T-1', 'pl', '2026-12-09T11:59:59Z'));
        $ledger->record($this->application('R-2', 'T-1', 'pl', '2026-12-09T12:00:00Z'));
        $ledger->record($this->application('R-0', 'T-1', 'pl', '2026-12-09T11:00:00Z'));
        $ledger->record($this->post('T-1', 'gm', '2026-12-01T12:00:00Z'));

        $before = new DateTimeImmutable('2026-12-09T07:00:00-05:00');

        self::assertSame(['R-0', 'R-1'], $this->ids($ledger->applicationsBefore($before, 10)));
        self::assertSame(['R-0'], $this->ids($ledger->applicationsBefore($before, 1)));
        self::assertSame(['R-1'], $this->ids($ledger->applicationsBefore($before, 10, 'R-0')));
    }

    protected function application(string $response, string $listing, string $applicant, string $at = '2026-12-09T12:00:00Z'): LedgerEntry
    {
        return LedgerEntry::application(ResponseId::of($response), ListingId::of($listing), MemberId::of($applicant), new DateTimeImmutable($at));
    }

    private function post(string $listing, string $author, string $at = '2026-12-09T12:00:00Z'): LedgerEntry
    {
        return LedgerEntry::post(ListingId::of($listing), MemberId::of($author), new DateTimeImmutable($at));
    }

    /**
     * @param list<LedgerEntry> $entries
     *
     * @return list<string>
     */
    private function ids(array $entries): array
    {
        return array_map(static fn (LedgerEntry $entry): string => $entry->id, $entries);
    }
}
