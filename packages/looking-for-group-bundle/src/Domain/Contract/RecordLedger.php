<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Domain\Contract;

use DateTimeImmutable;
use Phil\Listings\ListingId;
use Phil\Listings\MemberId;
use Tilttek\LookingForGroupBundle\Domain\LedgerEntry;
use Tilttek\LookingForGroupBundle\Domain\RecordKind;

/**
 * Who wrote each post's details and each application's message, and when: neither says so itself, and an export, an
 * erasure or a purge needs to know.
 *
 * Every read returns one page: the entries whose identifier comes after `$after`, by identifier, at most `$limit`. A
 * page shorter than the limit is the last one.
 */
interface RecordLedger
{
    /**
     * Adds the entry unless one of the same kind and identifier is there, in one step, and answers whether it did: of
     * two requests at the same instant, one only is told yes.
     */
    public function add(LedgerEntry $entry): bool;

    /**
     * Adds the entry, or replaces the one of the same kind and identifier.
     */
    public function record(LedgerEntry $entry): void;

    /**
     * Removes the entry; one that is not there is no error.
     */
    public function remove(RecordKind $kind, string $id): void;

    /**
     * @return list<LedgerEntry>
     */
    public function writtenBy(MemberId $author, RecordKind $kind, int $limit, string $after = ''): array;

    /**
     * @return list<LedgerEntry>
     */
    public function posts(int $limit, string $after = ''): array;

    /**
     * @return list<LedgerEntry>
     */
    public function applicationsTo(ListingId $listing, int $limit, string $after = ''): array;

    /**
     * The applications written before the instant.
     *
     * @return list<LedgerEntry>
     */
    public function applicationsBefore(DateTimeImmutable $before, int $limit, string $after = ''): array;
}
